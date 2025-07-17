<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Helpers\StringHelper;


class GerarController extends Controller
{
    public function gerar()
    {
        return view('gerar')->with('gerar_active', 'active');
    }

    public function geracao_arquivo(Request $request)
    {
        if (strlen($request->input('data-beneficio')) != 8) {
            return redirect()->back()->with('alert_error', 'Data de Benefício inválida!');
        }   
        $casa = $request->input('casa');
        $competencia = $request->input('competencia');
        $folha = $request->input('folha');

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
                AND VA.VACodFolha = ?
                AND VACodEmp = ?
                AND SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 5, 2) + SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 1, 4) = ?
                AND VA.VACodEvent IN (15600, 15601, 655)
                AND E.EVIndEvent IN ('P', 'D')
            GROUP BY 
                va.VAMatFunc,
                CAST(FC.FUNOMFUNC AS VARCHAR(30)), 
                (SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 7, 2) + SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 5, 2) + SUBSTRING(CONVERT(VARCHAR, FC.FUDTNASC), 1, 4)),
                LEFT(CONVERT(VARCHAR, CONVERT(BIGINT, FC.FUCPF)), 11),
                FC.FUSEXFUNC, va.VACodEmp, CCDescric,
                SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 5, 2) + '/' + SUBSTRING(CONVERT(VARCHAR, va.VADtRefer), 1, 4)
            ORDER BY Copetencia DESC;
        ", [$folha, $casa, $competencia]);
        //dd($dados);

        if (empty($dados)) {
            return redirect()->back()->with('alert_error', 'Nenhum registro encontrado');
        }

        // INICIO MONATGEM DE REGISTRO HEADER DO ARQUIVO DO PEDIDO

        $usuario = strtoupper(auth()->user()->username ?? 'SISTEMA'); // Nome de usuário que gerou o arquivo de pedidos
        $dataGeracao = now()->format('Ymd'); // Formato AAAAMMDD
        $horaGeracao = now()->format('H.i.s'); // Formato HH.MM.SS

        $linhaHeader = str_pad('LSUP5',5) .
        str_pad(substr($usuario, 0, 8), 8) .
        str_repeat(' ', 11) .
        $dataGeracao .
        str_pad($horaGeracao, 8) .
        'LAYOUT-16/06/2014' .
        str_repeat(' ', 107);

        //dd($linhaHeader);

        // FIM MONTAGEM DE REGISTRO HEADER DO ARQUIVO DO PEDIDO

        $sequencial = 1;

        // INICIO MONTAGEM PRODUTOS ELETRONICOS TICKET

        $clientes = [
            1 => ['codigo' => '6101440033', 'nome' => 'SENAI DR RO'],
            2 => ['codigo' => '348510047', 'nome' => 'FIERO'],
            3 => ['codigo' => '6101430037', 'nome' => 'IEL DR RO'],
            4 => ['codigo' => '6101450030', 'nome' => 'SESI DR RO'],
        ];

        $codigoCliente = $clientes[$casa]['codigo'] ?? '0000000000'; // PEGA CODIGO DO CLIENTE A PARTIR DO SELECT CASA
        $nomeEmpresa = $clientes[$casa]['nome'] ?? 'N/A'; // PEGA O NOME DA EMPRESA A PARTIR DO SELECT CASA

        $dataPedido = now()->format('Ymd'); // Formato AAAAMMDD
        $dataLiberacao = substr($competencia, 2, 4) . substr($competencia, 0, 2) . '25'; // Formato AAAAMMDD

        $mesReferencia = substr($competencia, 0, 2); // PEGA O MÊS DE REFERÊNCIA A PARTIR DO SELECT COMPETENCIA

        $linhaProduto =
        'T' .
        'F' .
        '02' .
        '0' .
        'F' .
        str_pad($codigoCliente, 10, ' ') .
        str_pad($nomeEmpresa, 24, ' ') .
        str_repeat(' ', 6) .
        $dataPedido .
        $dataLiberacao .
        str_repeat(' ', 17) .
        $mesReferencia .
        str_repeat(' ', 19) .
        '04' .
        '43' .
        str_repeat(' ', 48) .
        str_pad('SUP', 6, ' ') .
        str_pad($sequencial, 6, '0', STR_PAD_LEFT);

        $sequencial++;

        // FIM MONTAGEM PRODUTOS ELETRONICOS TICKET

        // INICIO MONTAGEM DE REGISTRO DE UNIDADES DE ENTREGA

        $tipoLogradouro = str_pad('RUA', 4, ' ');
        $logradouro = str_pad('RUI BARBOSA', 30, ' ');
        $numero = str_pad('1112', 6, ' ');
        $complemento = str_pad(' ', 10);
        $municipio = str_pad('PORTO VELHO', 25, ' ');
        $bairro = str_pad('ARIGOLANDIA', 15, ' ');
        $cep5primeiros = str_pad('76801', 5);
        $uf = str_pad('RO', 2);
        $interlocutor = strtoupper(StringHelper::removerAcentos(auth()->user()->name ?? 'SISTEMA'));
        $cep3ultimos = str_pad('186', 3);

        $linhaUnidadesEntrega =
        'T' .
        'F' .
        '02' .
        '2' .
        str_pad($nomeEmpresa, 26, ' ') .
        $tipoLogradouro .
        $logradouro .
        $numero .
        $complemento .
        $municipio .
        $bairro .
        $cep5primeiros .
        $uf .
        str_pad(substr($interlocutor, 0, 20), 20) .
        $cep3ultimos .
        str_repeat(' ', 7) .
        str_pad($sequencial, 6, '0', STR_PAD_LEFT);

        $sequencial++;

        //FIM MONTAGEM DE REGISTRO DE UNIDADES DE ENTREGA

        // INICIO REGISTRO DE FUNCIONARIOS

        // VAMatFUNC = Matricula do Funcionário
        // FUNOMFUNC = Nome do Funcionário
        // descricao_cr = Departamento
        // DtNascimento = Data de Nascimento
        // FUCPF = CPF do Funcionário
        // CASA = Casa que o Funcionario trabalha
        // VAValEvent = Valor do Beneficio
        // Copetencia = Competencia

        $totalFuncionarios = 0;
        $totalBeneficio = 0;
        $linhasFuncionarios = "";
        foreach ($dados as $dado){
            // FORMATA O DEPARTAMENTO DO FUNCIONARIO, DEIXANDO MAIUSCULO, SUBSTITUINDO Ç POR C E REMOVENDO ACENTOS
            $departamento = $dado->descricao_cr;
            $departamento = strtoupper($departamento);
            $departamento = str_replace(['Ç'], ['C'], $departamento);
            $departamento = Str::ascii($departamento);
            // FORMATA O VALOR DO BENEFICIO (7 INTEIROS E 2 DECIMAIS)
            $valor = number_format($dado->VAValEvent, 2, '.', '');
            $valor = str_pad(str_replace('.','', $valor), 9, '0', STR_PAD_LEFT);

            $linhaFuncionario = 
            'T' .
            'F' .
            '02' .
            '3' .
            str_pad($departamento, 26, ' ') .
            str_pad($dado->FUCPF, 12, ' ') .
            str_pad($dado->DtNascimento, 8) . // Formato DDMMAAAA
            str_repeat(' ', 18) .
            str_pad($clientes[$casa]['nome'], 26, ' ') .
            '00101' .
            str_pad($valor, 9) .
            'F' .
            'E' .
            str_pad($dado->FUNOMFUNC, 30, ' ') .
            str_repeat(' ', 6) .
            str_pad($dado->FUCPF, 11, '0', STR_PAD_LEFT) .
            str_pad($sequencial, 6, '0', STR_PAD_LEFT);

            $linhasFuncionarios .= $linhaFuncionario . PHP_EOL;

            $totalBeneficio += $dado->VAValEvent;
            $totalFuncionarios++;

            $sequencial++;
        };

        // FIM REGISTRO DE FUNCIONARIOS

        // INICIO REGISTRO DE TRAILLER

        $totalFuncionarios = str_pad($totalFuncionarios, 8, '0', STR_PAD_LEFT);

        $totalBeneficio = number_format($totalBeneficio, 2, '', '');
        $totalBeneficio = str_pad($totalBeneficio, 14, '0', STR_PAD_LEFT);

        $linhaTrailler = 
        'T' .
        'F' .
        '02' .
        '9' .
        $totalFuncionarios .
        $totalBeneficio .
        str_repeat(' ', 131) .
        str_pad($sequencial, 6, '0', STR_PAD_LEFT);

        $sequencial++;
        // FIM REGISTRO DE TRAILLER

        // INICIO REGISTRO TRAILLER DO ARQUIVO DE PEDIDO

        $quantidadeHeader = str_pad(1, 8, '0', STR_PAD_LEFT);
        $quantidadeTrailler = str_pad(1, 8, '0', STR_PAD_LEFT);

        $linhaTraillerArquivo = 
        'LSUP9' .
        $quantidadeHeader .
        $quantidadeTrailler .
        str_pad($totalFuncionarios, 8, '0', STR_PAD_LEFT) .
        str_repeat(' ', 277);

        // FIM REGISTRO TRAILLER DO ARQUIVO DE PEDIDO

        $conteudoCompleto = 
        $linhaHeader .
        PHP_EOL .
        $linhaProduto .
        PHP_EOL .
        $linhaUnidadesEntrega .
        PHP_EOL .
        $linhasFuncionarios .
        $linhaTrailler .
        PHP_EOL .
        $linhaTraillerArquivo;

        $nomeArquivo = 'pedido'.$folha.'_ticket_'.$clientes[$casa]['nome'].'_'.$competencia.'.txt';
        $caminhoArquivo = storage_path('app/public/'.$nomeArquivo);
        $arquivoExistente = file_exists($caminhoArquivo);
        file_put_contents($caminhoArquivo, $conteudoCompleto);

        // return response()->download($caminhoArquivo)->deleteFileAfterSend(true);
        return view('baixar')
        ->with('arquivo', asset('storage/'.$nomeArquivo))
        ->with('casa', $clientes[$casa]['nome'])
        ->with('competencia', substr($competencia, 0, 2).'/'.substr($competencia, 2, 6))
        ->with('arquivoExistente', $arquivoExistente)
        ->with('folha', $folha)
        ->with('totalBeneficio', number_format($totalBeneficio / 100, 2, ',', '.'));
    }
}
