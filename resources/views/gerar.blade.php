@extends('layout.default')

@section('content')

    <div class="row">
        <div class="col-12">
            <h3>Gerar arquivo de pedido</h3>
        </div>
        <div class="card py-4">
            <form method="POST" action="{{ route('gerar.arquivo') }}" enctype="multipart/form-data" onsubmit="exibirLoading()">
                @csrf
                <div class="row">
                    <div class="col-3">
                        <select class="form-control" name="casa" required>
                            <option value="" selected>Selecione a casa</option>
                            <option value="1">SENAI</option>
                            <option value="2">FIERO</option>
                            <option value="3">IEL</option>
                            <option value="4">SESI</option>
                        </select>
                    </div>
                    <div class="col-3">
                        <select class="form-control" name="competencia" id="competencia" required>
                            <option value="" selected>Selecione a competência</option>
                        </select>
                    </div>
                    <div class="col-3">
                        <input type="text" required class="form-control" name="data-beneficio" placeholder="Liberação do benefício. Ex.: 25042025">
                    </div>
                    <div class="col-3">
                        <select class="form-control" name="folha" required>
                            <option value="" selected>Selecione a folha</option>
                            <option value="13">Mensal</option>
                            <option value="27">Complementar</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end align-items-center mt-3">
                    <img id="loading" src="{{ asset('images/loading.gif') }}" style="display: none;" width="40" height="40" alt="Carregando...">
                        <button type="submit" id="gerarBtn" class="btn btn-primary"><i class="ti ti-search"></i> Gerar arquivo</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function exibirLoading() {
            document.getElementById('gerarBtn').disabled = true; // Desabilita o botão
            document.getElementById('loading').style.display = 'block'; // Exibe o loading
        }

        $(document).ready(function() {
            $.ajax({
                url: "{{ route('competencias.get') }}",
                method: "GET",
                success: function(data) {
                    let competenciaSelect = $("#competencia");
                    competenciaSelect.empty();
                    competenciaSelect.append('<option value="" selected>Selecione a competência</option>');

                    data.forEach(function(item) {
                        competenciaSelect.append('<option value="' + item.Copetencia + '">' + item.CopetenciaNome + '</option>');
                    });
                },
                error: function(xhr) {
                    console.log("Erro ao buscar competências:", xhr);
                }
            });
        });
    </script>

@endsection