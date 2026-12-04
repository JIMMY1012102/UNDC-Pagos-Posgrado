# Checklist de despliegue en el servidor de la universidad (pre-producción)

El dueño desplegará mediante Dokploy en el servidor UNDC administrado por OTI. Los detalles de Dokploy, permisos, versiones y recursos están por confirmar con OTI. Esta lista no es una guía de instalación.

- [ ] Rama integrada y CI aprobada.
- [ ] OTI confirmó el mecanismo Dokploy, el acceso, los permisos y quién será responsable.
- [ ] OTI confirmó sistema operativo, versiones de PHP/MariaDB/Nginx o Apache y recursos.
- [ ] OTI confirmó base exclusiva para la aplicación, subdominio, certificado HTTPS, respaldos y monitoreo.
- [ ] El catálogo publicado contiene información oficial validada por OTI y Tesorería.
- [ ] No ejecutar `DemoSeeder` ni mostrar datos DEMO en pre-producción.
- [ ] `PAYME_ENABLED=false`; no hay cobro real habilitado.
- [ ] Revisar la aplicación con OTI y registrar incidencias.

## Antes de producción

- [ ] Integración Pay-me/Alignet implementada y validada.
- [ ] HTTPS con certificado válido confirmado.
- [ ] Activación de `PAYME_ENABLED=true` autorizada y validada.

Los requisitos de producción no convierten la pre-producción en un entorno de cobro ni autorizan el despliegue por sí mismos.
