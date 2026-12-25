<?php

namespace Tests\Feature\Modules\Pagos;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class VerificationAuthorityTest extends TestCase
{
    public function test_only_verify_service_writes_verification_evidence(): void
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(app_path(), FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            if (preg_match("/'(verificado_en|fuente_verificacion)'\\s*=>/", file_get_contents($file->getPathname()))) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        $this->assertSame([app_path('Modules/Pagos/Services/ConsultarCobroEnPasarela.php')], $files);
    }
}
