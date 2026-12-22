<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('citas:completar-pasadas')]
#[Description('Deshabilitado: las citas deben marcarse como atendidas manualmente')]
class CompleteExpiredAppointments extends Command
{
    public function handle(): int
    {
        $this->error('El autocompletado está deshabilitado. Marca la asistencia desde la agenda.');

        return self::FAILURE;
    }
}
