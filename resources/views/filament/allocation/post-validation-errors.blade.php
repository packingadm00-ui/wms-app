<x-filament::modal id="post-validation-errors" width="2xl">
    <x-slot name="heading">
        {{ $validationHeading ?? 'Allocation tidak dapat diproses' }}
    </x-slot>

    <div class="space-y-3">
        <p class="text-sm text-gray-600 dark:text-gray-300">
            {{ $validationIntro ?? 'Periksa masalah berikut, lakukan perbaikan, lalu coba kembali.' }}
        </p>

        @if (! empty($validationIssues))
            <ol class="list-decimal space-y-2 ps-5 text-sm text-danger-600 dark:text-danger-400">
                @foreach ($validationIssues as $issue)
                    <li>{{ $issue }}</li>
                @endforeach
            </ol>
        @else
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Tidak ada detail validasi yang diterima.
            </p>
        @endif
    </div>
</x-filament::modal>
