<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompetenciasController extends Controller
{
    public function getCompetencias()
    {
        $competencias = DB::connection('sqlsrv')->select("
            SELECT 
                SUBSTRING(convert(Varchar,va.VADtRefer), 5, 2) + SUBSTRING(convert(Varchar,va.VADtRefer), 1, 4) AS Copetencia,
                SUBSTRING(convert(Varchar,va.VADtRefer), 5, 2) + '/' + SUBSTRING(convert(Varchar,va.VADtRefer), 1, 4) AS CopetenciaNome
            FROM ValMes AS VA
            INNER JOIN Eventos E ON VA.VACodEvent = E.EVCodEvent
            INNER JOIN FUNCIONA FC ON VA.VAMatFunc = FC.FUMATFUNC AND VA.VACodEmp = FC.FUCODEMP
            WHERE VA.VACodFolha = 13
            AND VA.VACodEvent IN (15600) 
            AND E.EVIndEvent IN ('P', 'D')
            GROUP BY va.VADtRefer
        ");

        return response()->json($competencias);
    }
}
