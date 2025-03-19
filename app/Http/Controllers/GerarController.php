<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GerarController extends Controller
{
    public function gerar()
    {
        return view('gerar')->with('gerar_active', 'active');
    }

    public function geracao_arquivo(Request $request)
    {
        $casa = $request->input('casa');
        $competencia = $request->input('competencia');

        $dados = DB::connection('sqlsrv')->select("
            SELECT 
                va.VAMatFunc,
                CAST(FC.FUNOMFUNC AS VARCHAR(30)) AS FUNOMFUNC, 
                ISNULL(LEFT(
                    (
                        SELECT (
                            SELECT SUBSTRING(CCDescric, v.number, 1)
                            FROM master..spt_values v
                            WHERE v.type = 'P' 
                            AND v.number BETWEEN 1 AND LEN(CCDescric)
                            AND SUBSTRING(CCDescric, v.number, 1) LIKE '[A-Za-z0-9 ]'
                            FOR XML PATH(''), TYPE
                        ).value('.', 'VARCHAR(MAX)')
                    ), 26
                ), 'Sem descrição') AS descricao_cr, 
                (SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 7, 2) + SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 5, 2) + SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 1, 4)) AS DtNascimento,
                LEFT(CONVERT(VARCHAR, CONVERT(BIGINT, FC.FUCPF)), 11) AS FUCPF,
                CASE WHEN FC.FUSEXFUNC = 'F' THEN 'Feminino' ELSE 'Masculino' END AS SEXO,
                CASE 
                    WHEN va.VACodEmp = 1 THEN 'SENAI'
                    WHEN va.VACodEmp = 2 THEN 'FIERO'
                    WHEN va.VACodEmp = 3 THEN 'IEL'
                    WHEN va.VACodEmp = 4 THEN 'SESI'
                    ELSE 'N/A' 
                END AS CASA, 
                SUM(CAST(VA.VAValEvent AS NUMERIC(7, 2))) AS VAValEvent,
                SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 5, 2) + '/' + SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 1, 4) AS Copetencia
            FROM 
                ValMes AS VA
                INNER JOIN Eventos E ON VA.VACodEvent = E.EVCodEvent
                INNER JOIN FUNCIONA FC ON VA.VAMatFunc = FC.FUMATFUNC
                AND VA.VACodEmp = FC.FUCODEMP
                LEFT JOIN dbo.CenCusto ON FC.FUCODEMP = dbo.CenCusto.CCCODEMP 
                AND FC.FUCENTRCUS = dbo.CenCusto.CCCodigo
            WHERE 1=1
                AND VA.VACodFolha = 13
                AND VACodEmp = ?
                AND SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 5, 2) + SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 1, 4) = ?
                AND VA.VACodEvent IN (15600, 15601)
                AND E.EVIndEvent IN ('P', 'D')
            GROUP BY 
                va.VAMatFunc,
                CAST(FC.FUNOMFUNC AS VARCHAR(30)), 
                (SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 7, 2) + SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 5, 2) + SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 1, 4)),
                LEFT(CONVERT(VARCHAR, CONVERT(BIGINT, FC.FUCPF)), 11),
                FC.FUSEXFUNC, va.VACodEmp, CCDescric,
                SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 5, 2) + '/' + SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 1, 4)
            ORDER BY Copetencia DESC;
        ", [$casa, $competencia]);
        dd($dados);
    }
}
