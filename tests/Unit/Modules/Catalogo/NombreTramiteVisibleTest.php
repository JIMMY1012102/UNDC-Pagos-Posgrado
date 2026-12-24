<?php

namespace Tests\Unit\Modules\Catalogo;

use App\Modules\Catalogo\Services\NombreTramiteVisible;
use PHPUnit\Framework\TestCase;

class NombreTramiteVisibleTest extends TestCase
{
    public function test_convierte_mayusculas_de_sispagos_a_escritura_normal_con_tildes(): void
    {
        $this->assertSame('Certificado de estudios de maestría', NombreTramiteVisible::desde('CERTIFICADO DE ESTUDIOS MAESTRIA'));
        $this->assertSame('Derecho de matrícula de doctorado', NombreTramiteVisible::desde('DERECHO DE MATRICULA DOCTORADO'));
        $this->assertSame('Inscripción de proyecto de tesis para maestría o doctorado', NombreTramiteVisible::desde('INSCRIPCIÓN DE PROYECTO DE TESIS PARA MAESTRÍA O DOCTORADO'));
        $this->assertSame('Derecho de trámite administrativo', NombreTramiteVisible::desde('DERECHO DE TRAMITE ADMINISTRATIVO'));
        $this->assertSame('Constancia de no adeudo de la Escuela de Posgrado', NombreTramiteVisible::desde('CONSTANCIA DE NO ADEUDO DE LA ESCUELA DE POSGRADO'));
        $this->assertSame('Constancia de similitud de posgrado (Turnitin)', NombreTramiteVisible::desde('CONSTANCIA DE SIMILITUD DE POSGRADO (TURNITIN)'));
        $this->assertSame('Convalidación de asignatura (por asignatura)', NombreTramiteVisible::desde('CONVALIDACIÓN DE ASIGNATURA (por asignatura)'));
    }

    public function test_respeta_nombres_que_ya_vienen_bien_escritos_y_vacios(): void
    {
        $this->assertSame('Carné de biblioteca', NombreTramiteVisible::desde('Carné de biblioteca'));
        $this->assertSame('', NombreTramiteVisible::desde(null));
    }
}
