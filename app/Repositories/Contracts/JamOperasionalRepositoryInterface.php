<?php

namespace App\Repositories\Contracts;

use App\Models\JamOperasional;

interface JamOperasionalRepositoryInterface
{
    public function getPengaturan(): JamOperasional;
    public function updatePengaturan(array $data): bool;
    public function getJamEvaluasi(): string;
}