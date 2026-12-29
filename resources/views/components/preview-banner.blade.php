{{-- Penanda Preview: muncul hanya untuk administrator pada draft yang belum terlihat pengunjung. --}}
@props(['editUrl'])

<div class="bg-ink text-white" role="status">
    <p class="container-page py-3 text-small">
        <strong class="font-semibold">Preview.</strong>
        This is a draft view and is not yet visible to visitors.
        <a href="{{ $editUrl }}" class="ml-2 underline">Back to editor</a>
    </p>
</div>
