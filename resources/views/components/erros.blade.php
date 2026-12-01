{{-- Erros de validação no topo do formulário, como no Campus. --}}
@if ($errors->any())
    <div class="alert error" role="alert">
        @foreach ($errors->all() as $erro)
            {{ $erro }}@unless ($loop->last)<br>@endunless
        @endforeach
    </div>
@endif
