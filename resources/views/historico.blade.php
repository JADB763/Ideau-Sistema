<x-layouts.app titulo="Histórico" pagina="historico">
<div class="page-heading"><div><div class="eyebrow">ATIVIDADE DO CAMPUS</div><h1>Histórico</h1><p>Até 200 movimentações recentes {{ auth()->user()->isCoordenacao() ? 'do sistema' : 'dos seus processos' }}.</p></div></div>
<section class="panel"><x-historico :eventos="$eventos" :entidade="true" /></section>
</x-layouts.app>
