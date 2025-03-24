@extends('layout.default')

@section('content')

<div class="row">
    <div class="col-12">
        <div class="card text-center">
            <h3 class="mt-3 text-center">Arquivo gerado com sucesso!</h3>
            @if($arquivoExistente)
            <small class="text-warning">O arquivo dessa casa, competência e tipo de folha já existia no sistema e foi sobrescrito.</small>
            @endif
            <div class="card-body text-center">
                <img src="{{ asset('images/verified.gif') }}" width="300" height="300" class="img-fluid text-center" alt="Arquivo gerado com sucesso!">
            </div>
            <div class="card-body text-center">
                <a href="{{ $arquivo }}" download class="btn btn-primary"><i class="ti ti-download"></i> Baixar arquivo</a>
                <a href="{{ route('gerar') }}" class="btn btn-secondary"><i class="ti ti-arrow-left"></i> Voltar</a>
            </div>
            <div class="card-body text-center">
                <h4>Detalhes do pedido gerado</h4>
                <p><strong>Casa: </strong> {{ $casa }}</p>
                <p><strong>Competência: </strong> {{ $competencia }}</p>
                <p>
                    <strong>Folha:</strong>
                    @if ($folha == 13)
                    Mensal
                    @else
                    Complementar
                    @endif
                </p>
                <p><strong>Valor total: </strong> R${{ $totalBeneficio }}</p>
            </div>
        </div>
    </div>
</div>

@endsection