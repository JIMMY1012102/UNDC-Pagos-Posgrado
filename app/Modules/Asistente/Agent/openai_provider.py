"""Proveedor para servidores compatibles con OpenAI (Kimi, vLLM, Ollama, LiteLLM)."""
from __future__ import annotations

import json
import logging
import os
from typing import Any

import httpx
from mcp import ClientSession

from .service import _model_chain, _ModelUnavailable, _plain_text, _system_instruction


logger = logging.getLogger(__name__)


class _ModelError(RuntimeError):
    """The server answered with an HTTP error status."""

    def __init__(self, status: int) -> None:
        super().__init__(f"LLM server answered with status {status}")
        self.status = status


def _openai_tools(mcp_tools: list[Any]) -> list[dict[str, Any]]:
    return [{
        "type": "function",
        "function": {
            "name": tool.name,
            "description": tool.description or tool.name,
            "parameters": tool.inputSchema or {"type": "object", "properties": {}},
        },
    } for tool in mcp_tools]


class OpenAICompatibleProvider:
    def __init__(self, max_tool_rounds: int, transport: httpx.AsyncBaseTransport | None = None) -> None:
        self.base_url = os.getenv("LLM_BASE_URL", "").strip().rstrip("/")
        self.api_key = os.getenv("LLM_API_KEY", "").strip()
        self.models = _model_chain("LLM")
        self.timeout = float(os.getenv("LLM_TIMEOUT", "").strip() or 30)
        # Solo un "false" explícito desactiva la verificación del certificado.
        self.verify_tls = os.getenv("LLM_VERIFY_TLS", "").strip().lower() not in ("false", "0", "no", "off")
        self.max_tool_rounds = max_tool_rounds
        self.transport = transport

    def is_configured(self) -> bool:
        return bool(self.base_url and self.models)

    async def generate(self, session: ClientSession, message: str, mcp_tools: list[Any]) -> str:
        headers = {"Authorization": f"Bearer {self.api_key}"} if self.api_key else {}
        tools = _openai_tools(mcp_tools)
        async with httpx.AsyncClient(
            headers=headers, timeout=self.timeout, verify=self.verify_tls, transport=self.transport,
        ) as client:
            # Los fallos de transporte (httpx.TransportError) no se capturan: afectan a todos los modelos.
            for model in self.models:
                try:
                    return await self._run_model(client, session, model, message, tools)
                except _ModelUnavailable as exc:
                    logger.warning("LLM model %s returned no usable answer: %s", model, exc)
                except _ModelError as exc:
                    # Una clave rechazada es igual para todos los modelos.
                    if exc.status in (401, 403) or exc.status < 400:
                        raise
                    logger.warning("LLM model %s failed with API status %s", model, exc.status)
        raise RuntimeError("No configured LLM model could answer")

    async def _run_model(
        self, client: httpx.AsyncClient, session: ClientSession, model: str,
        message: str, tools: list[dict[str, Any]],
    ) -> str:
        url = f"{self.base_url}/chat/completions"
        history: list[dict[str, Any]] = [
            {"role": "system", "content": _system_instruction()},
            {"role": "user", "content": message},
        ]
        for round_number in range(self.max_tool_rounds + 1):
            payload: dict[str, Any] = {"model": model, "messages": history, "temperature": 0.2}
            if tools:
                payload["tools"] = tools
            response = await client.post(url, json=payload)

            # Solo en la primera vuelta: si ya hubo tool_calls, el servidor sí admite herramientas.
            if round_number == 0 and tools and response.status_code == 400 and "tool" in response.text.lower():
                logger.warning("LLM model %s rejected the tools field; retrying once without tools", model)
                del payload["tools"]
                tools = []
                response = await client.post(url, json=payload)

            if not response.is_success:
                raise _ModelError(response.status_code)
            try:
                reply = response.json()["choices"][0]["message"]
                calls = reply.get("tool_calls") or []
                if not calls:
                    answer = reply.get("content")
                    if isinstance(answer, str) and answer.strip():
                        return _plain_text(answer)
                    raise _ModelUnavailable("empty response")

                parsed = []
                for index, call in enumerate(calls):
                    call.setdefault("id", f"call_{round_number}_{index}")
                    arguments = call["function"].get("arguments") or {}
                    if isinstance(arguments, str):
                        arguments = json.loads(arguments)
                    if not isinstance(arguments, dict):
                        raise _ModelUnavailable("invalid tool arguments")
                    parsed.append((call["id"], call["function"]["name"], arguments))
            except (ValueError, KeyError, IndexError, TypeError, AttributeError) as exc:
                raise _ModelUnavailable("malformed response") from exc

            # Se devuelve el mensaje tal cual: algunos modelos Kimi exigen su reasoning_content.
            history.append(reply)
            for call_id, name, arguments in parsed:
                result = await session.call_tool(name, arguments=arguments)
                history.append({
                    "role": "tool",
                    "tool_call_id": call_id,
                    "content": json.dumps({
                        "isError": result.isError,
                        "content": [
                            {"type": item.type, "text": getattr(item, "text", "")}
                            for item in (result.content or [])
                        ],
                    }, ensure_ascii=False),
                })
        raise _ModelUnavailable("exceeded the maximum tool-call rounds")
