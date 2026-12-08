{{--
    <x-page-header> — cabeçalho de página (E4.2): `h1.h4` + subtítulo opcional e ações
    alinhadas à direita. Sem margem própria (use `vstack gap-3` no container).
    Abaixo de `lg`, título e ações empilham. O botão cheio (primário) é o último.

    Props:  title (obrigatório), subtitle.
             sticky — formulário longo: as ações ficam numa barra no pé do miolo
             (`admin-save-bar`). Sem a marca, nada gruda. O componente não
             sabe se o formulário mudou. O recuo da faixa está em admin.css.
    Slots:  `breadcrumb` — caminho acima do `h1`. Cada passo é um
            `<li class="breadcrumb-item">`. Sem o slot, o caminho não sai.
            `actions` — botões/links via <x-btn>. Abaixo de `lg` empilham e o
            primário, por último, fica cheio. No `lg`, ficam à direita.
            Atributos do slot (classe, `style`, `x-effect`, `wire:ignore.self`)
            caem na barra. A view é que esconde a ação quando não há mudança.

    Exemplo:
      <x-page-header title="Editar produto" subtitle="Loja" sticky>
          <x-slot:breadcrumb>
              <li class="breadcrumb-item"><a href="{{ route('...') }}">Produtos</a></li>
              <li class="breadcrumb-item active" aria-current="page">Bolo</li>
          </x-slot:breadcrumb>
          <x-slot:actions>
              <x-btn variant="secondary" outline href="{{ route('...') }}">Voltar</x-btn>
              <x-btn type="submit">Salvar</x-btn>
          </x-slot:actions>
      </x-page-header>
--}}
@props([
    'title',
    'subtitle' => null,
    'actions' => null,
    'breadcrumb' => null,
    'sticky' => false,
])

<div {{ $attributes->class(['d-flex', 'flex-column', 'flex-lg-row', 'align-items-center', 'align-items-stretch', 'align-items-lg-center', 'justify-content-between', 'gap-2']) }}>
    <div>
        @if ($breadcrumb !== null && ! $breadcrumb->isEmpty())
            <nav aria-label="Caminho">
                <ol class="breadcrumb mb-0">{{ $breadcrumb }}</ol>
            </nav>
        @endif
        <h1 class="h4 mb-0">{{ $title }}</h1>
        @if ($subtitle !== null)
            <div class="text-muted small">{{ $subtitle }}</div>
        @endif
    </div>

    @if ($actions !== null && ! $actions->isEmpty())
        <div {{ $actions->attributes->class([
            'd-flex',
            'flex-column',
            'flex-lg-row',
            'align-items-stretch',
            'align-items-lg-center',
            'justify-content-end',
            'gap-2',
            'flex-shrink-0',
            'fixed-bottom' => $sticky,
            'admin-save-bar' => $sticky,
            'bg-body' => $sticky,
            'border-top' => $sticky,
            'p-3' => $sticky,
        ]) }}>{{ $actions }}</div>
    @endif
</div>
