<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\Contracts\AbsensiRepositoryInterface;
use App\Repositories\Contracts\SiswaRepositoryInterface;
use Inertia\Inertia;

class DasborController extends Controller
{
    public function __construct(
        protected AbsensiRepositoryInterface $absensiRepo,
        protected SiswaRepositoryInterface $siswaRepo
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isIctAdmin = $user->hasRole('ICT') || $user->can('ict.admin'); 
        return Inertia::render('Dasbor/Index', [
            'statistik' => $this->absensiRepo->getStatistikHariIni(),
            'logTerbaru' => $this->absensiRepo->getLogTerbaru(5),
            'isIctAdmin' => $isIctAdmin,
        ]);
    }
}