{{-- Content container for authenticated pages. The page chrome (sidebar, profile,
     logout) now lives in the sidebar layout, so this is just a centered wrapper.
     Single root element so it can wrap a Livewire component's view. --}}
<div class="mx-auto max-w-6xl px-6 py-8 lg:px-8">
    {{ $slot }}
</div>
