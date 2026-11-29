<x-filament-widgets::widget>
    <x-filament::section heading="Snel naar" icon="heroicon-o-bolt">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:.75rem">
            @foreach($actions as $action)
                <a href="{{ $action['url'] }}" @if(!empty($action['external'])) target="_blank" rel="noopener" @endif
                   class="fi-quick-action"
                   style="display:flex;gap:.85rem;align-items:center;padding:.9rem 1rem;border-radius:.75rem;border:1px solid rgb(0 0 0 / .08);text-decoration:none;transition:border-color .15s,background .15s">
                    <span style="display:grid;place-items:center;width:2.4rem;height:2.4rem;border-radius:.6rem;background:rgb(164 135 72 / .12);color:#a48748;flex:none">
                        <x-filament::icon :icon="$action['icon']" style="width:1.25rem;height:1.25rem" />
                    </span>
                    <span>
                        <span style="display:block;font-weight:600;font-size:.9rem">{{ $action['label'] }}</span>
                        <span style="display:block;font-size:.78rem;opacity:.6">{{ $action['hint'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
        <style>.fi-quick-action:hover{border-color:#a48748 !important;background:rgb(164 135 72 / .06)}</style>
    </x-filament::section>
</x-filament-widgets::widget>
