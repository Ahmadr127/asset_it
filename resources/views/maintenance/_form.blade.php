@php
    $isEdit = $record !== null;
    $type = $asset->deviceType;
    $selectedTypeId = old('device_type_id', $asset->device_type_id);
    $checklistState = $checklist;
    $typeReloadUrl = $isEdit
        ? route('maintenance.edit', $record)
        : route('maintenance.create', ['asset_id' => $asset->id]);
@endphp

<x-card>
    <x-slot name="title">{{ $isEdit ? 'Edit Maintenance '.$record->maintenance_no : 'Form Maintenance — '.$asset->asset_code }}</x-slot>
    <x-slot name="subtitle">{{ $type?->name ?: 'Jenis perangkat belum ditentukan' }}</x-slot>
    <x-slot name="actions">
        <a href="{{ $isEdit ? route('maintenance.show', $record) : route('maintenance.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </x-slot>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-sm bg-sp-primary/5 border border-sp-primary/10 rounded-lg p-3 mb-4">
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Kode Aset</div><div class="font-bold text-sp-navy">{{ $asset->asset_code }}</div></div>
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Hostname</div><div>{{ $asset->hostname ?: '-' }}</div></div>
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Pengguna</div><div>{{ $asset->pic_name ?: '-' }}</div></div>
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Unit</div><div>{{ $asset->unit_name ?: ($asset->currentOrganizationUnit?->name ?: '-') }}</div></div>
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Lokasi</div><div>{{ $asset->location_label ?: ($asset->currentLocation?->label() ?: '-') }}</div></div>
    </div>


    <form action="{{ $isEdit ? route('maintenance.update', $record) : route('maintenance.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="asset_id" value="{{ $asset->id }}">
        @if(! $isEdit && ! empty($planId))
            <input type="hidden" name="plan_id" value="{{ $planId }}">
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-4">
            <x-input name="maintenance_date" label="Tanggal Maintenance" type="date" :value="$record?->maintenance_date?->format('Y-m-d') ?? now()->toDateString()" :required="true" />
            <x-input name="check_time" label="Jam Pemeriksaan" type="time" :value="$record?->check_time ?? now()->format('H:i')" />
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Teknisi</label>
                <x-searchable-select name="technician_user_id" :options="collect($technicians)->map(fn($t) => ['value' => $t->id, 'label' => $t->name])" :selected="old('technician_user_id', $record?->technician_user_id ?? auth()->id())" placeholder="— Pilih —" />
            </div>
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Status</label>
                <x-searchable-select name="status" :options="[['value' => 'Draft', 'label' => 'Draft'], ['value' => 'Selesai', 'label' => 'Selesai']]" :selected="old('status', $record?->status ?? 'Draft')" placeholder="— Pilih —" />
            </div>
            <div class="mb-3 md:col-span-2">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Jenis Perangkat <span class="text-red-500">*</span></label>
                <select name="device_type_id" id="device_type_id"
                        data-reload-url="{{ $typeReloadUrl }}"
                        onchange="if (this.value) { window.location = this.dataset.reloadUrl + (this.dataset.reloadUrl.includes('?') ? '&' : '?') + 'device_type_id=' + encodeURIComponent(this.value); }"
                        class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md @error('device_type_id') border-red-400 @enderror">
                    <option value="">— Pilih jenis perangkat —</option>
                    @foreach($deviceTypes as $deviceType)
                        <option value="{{ $deviceType->id }}" {{ (string) $selectedTypeId === (string) $deviceType->id ? 'selected' : '' }}>{{ $deviceType->name }}</option>
                    @endforeach
                </select>
                @error('device_type_id')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
              
            </div>
        </div>

        <h4 class="text-sm font-bold text-sp-navy mb-2 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-clipboard-data"></i> Pemeriksaan {{ $type?->name }}</h4>
        <x-dynamic-fields :groups="$groups" :values="$values" />

        <h4 class="text-sm font-bold text-sp-navy mb-2 mt-4 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-check2-square"></i> Checklist Perawatan</h4>
        @if($checklists->isEmpty())
            <p class="text-xs text-gray-400 mb-4">Belum ada checklist untuk jenis ini.</p>
        @else
            @php
                // Warna radio pill per status.
                $statusColors = [
                    'Sudah dilakukan' => 'green',
                    'Tidak diperlukan' => 'gray',
                    'Belum dilakukan' => 'red',
                ];
            @endphp
            <div class="overflow-x-auto border border-gray-200 rounded-lg mb-4" data-checklist-table>
                {{-- Kolom Item menyerap sisa ruang; kolom status + Catatan rapat di pojok kanan. --}}
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-1.5 py-1 text-center font-semibold text-gray-600 whitespace-nowrap" style="min-width: 2.5rem">No</th>
                            <th class="w-full px-1.5 py-1 text-left font-semibold text-gray-600 whitespace-nowrap">Item</th>
                            @foreach($checklistStatuses as $status)
                                <th class="px-1.5 py-1 text-center font-semibold text-gray-600">
                                    <label class="inline-flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer" title="Cek semua sebagai {{ $status }}">
                                        <span>{{ $status }}</span>
                                        <input type="radio"
                                               name="checklist_check_all"
                                               value="{{ $status }}"
                                               data-checklist-check-all="{{ $status }}"
                                               aria-label="Cek semua sebagai {{ $status }}"
                                               class="h-3.5 w-3.5 shrink-0 cursor-pointer accent-sp-primary">
                                    </label>
                                </th>
                            @endforeach
                            <th class="px-1.5 py-1 text-left font-semibold text-gray-600" style="min-width: 18rem">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($checklists as $item)
                            @php
                                $selectedStatus = old('checklist.'.$item->code.'.status', $checklistState[$item->code]['status'] ?? '');
                                // Catatan hanya muncul & wajib untuk status ini.
                                $notesRequired = in_array((string) $selectedStatus, ['Tidak diperlukan', 'Belum dilakukan'], true);
                            @endphp
                            <tr>
                                <td class="px-1.5 py-1 text-center text-gray-500">{{ $loop->iteration }}</td>
                                <td class="px-1.5 py-1 whitespace-nowrap">{{ $item->name }}</td>
                                @foreach($checklistStatuses as $status)
                                    <td class="px-1.5 py-1">
                                        <div class="flex justify-center">
                                            {{-- Satu pill per kolom, style radio pill tetap seperti semula. --}}
                                            <x-radio-pills
                                                :name="'checklist['.$item->code.'][status]'"
                                                :options="[$status => $status]"
                                                :selected="(string) $selectedStatus === (string) $status ? $status : ''"
                                                :colors="[$status => $statusColors[$status] ?? 'primary']"
                                            />
                                        </div>
                                    </td>
                                @endforeach
                                <td class="px-1.5 py-1" style="min-width: 18rem">
                                    <input type="text"
                                           name="checklist[{{ $item->code }}][notes]"
                                           data-checklist-notes
                                           aria-label="Catatan {{ $item->name }}"
                                           value="{{ old("checklist.{$item->code}.notes", $checklistState[$item->code]['notes'] ?? '') }}"
                                           placeholder="Catatan (wajib diisi)"
                                           @required($notesRequired)
                                           @disabled(! $notesRequired)
                                           class="w-full text-sm px-2 py-1 border border-gray-300 rounded-md @if(! $notesRequired) hidden @endif">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h4 class="text-sm font-bold text-sp-navy mb-2 mt-4 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-card-text"></i> Kondisi & Temuan</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mb-4">
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Kondisi Fisik</label>
                <x-searchable-select name="physical_condition" :options="collect($physicalConditions)->map(fn($c) => ['value' => $c, 'label' => $c])" :selected="old('physical_condition', $record?->physical_condition)" placeholder="—" />
            </div>
            <div class="md:col-span-2 xl:col-span-2">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Keterangan</label>
                <textarea name="notes" rows="4" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" placeholder="Catatan / keterangan hasil pemeriksaan...">{{ old('notes', $record?->notes) }}</textarea>
            </div>
        </div>

        <h4 class="text-sm font-bold text-sp-navy mb-2 mt-4 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-arrow-repeat"></i> Tindak Lanjut</h4>
        <div class="mb-4">
            <label class="block text-sm font-semibold text-sp-navy mb-1">Status Tindak Lanjut</label>
            <x-radio-pills
                name="follow_up_status"
                :options="collect($followUpStatuses)->mapWithKeys(fn ($s) => [$s => $s])->all()"
                :selected="old('follow_up_status', $record?->follow_up_status)"
                :colors="['Perlu' => 'amber', 'Tidak Perlu' => 'green']"
            />
            @if($isEdit && $record?->follow_up_status && ! in_array($record->follow_up_status, $followUpStatuses, true))
                <p class="mt-1 text-[11px] text-gray-400">
                    Nilai lama tersimpan: <strong>{{ $record->follow_up_status }}</strong>. Pilih salah satu opsi di atas untuk menggantinya.
                </p>
            @endif
        </div>

        <h4 class="text-sm font-bold text-sp-navy mb-2 mt-4 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-paperclip"></i> Dokumentasi</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Kategori Lampiran</label>
                <x-radio-pills
                    name="attachment_category"
                    :options="['DOKUMEN' => 'Dokumen', 'FOTO' => 'Foto', 'HASIL_TEST' => 'Hasil Test']"
                    :selected="old('attachment_category', 'DOKUMEN')"
                    :colors="['DOKUMEN' => 'blue', 'FOTO' => 'green', 'HASIL_TEST' => 'amber']"
                />
            </div>
            <x-input name="attachments[]" label="Unggah Lampiran (maks 10 MB per file)" type="file" multiple />
        </div>

        @if($isEdit && $record->attachments->isNotEmpty())
            <div class="mt-3 space-y-1">
                @foreach($record->attachments as $attachment)
                    <div class="flex items-center justify-between text-xs border border-gray-200 rounded px-2 py-1.5">
                        <span><i class="bi bi-file-earmark"></i> {{ $attachment->original_name }} <span class="text-gray-400">({{ number_format($attachment->size_bytes / 1024, 1) }} KB)</span></span>
                        @if(auth()->user()->hasPermission('maintenance.update'))
                            <form action="{{ route('maintenance.attachments.destroy', [$record, $attachment]) }}" method="POST" onsubmit="return confirm('Hapus lampiran ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 font-semibold">Hapus</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="flex justify-end gap-2 mt-5 pt-3 border-t border-gray-100">
            <a href="{{ $isEdit ? route('maintenance.show', $record) : route('maintenance.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
            <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-check-lg"></i> Simpan Maintenance
            </button>
        </div>
    </form>

    @once
    @push('scripts')
    <script>
        // Catatan hanya tampil & wajib untuk status ini; sisanya disembunyikan + disabled.
        const checklistNotesStatuses = ['Tidak diperlukan', 'Belum dilakukan'];

        function syncChecklistNotes(table) {
            table.querySelectorAll('tbody tr').forEach((row) => {
                const notes = row.querySelector('[data-checklist-notes]');
                if (!notes) return;

                const checked = row.querySelector('input[type="radio"]:checked');
                const show = checked && checklistNotesStatuses.includes(checked.value);

                notes.classList.toggle('hidden', !show);
                notes.disabled = !show;
                notes.required = show;

                if (!show) {
                    notes.value = '';
                }
            });
        }

        document.querySelectorAll('[data-checklist-table]').forEach(syncChecklistNotes);

        document.addEventListener('change', function (event) {
            const radio = event.target.closest && event.target.closest('tbody input[type="radio"]');
            if (!radio) return;

            const table = radio.closest('[data-checklist-table]');
            if (table) syncChecklistNotes(table);
        });

        document.addEventListener('click', function (event) {
            const checkAll = event.target.closest('[data-checklist-check-all]');
            if (!checkAll) return;

            // Radio header: hanya saat terpilih.
            if (!checkAll.checked) return;

            const table = checkAll.closest('[data-checklist-table]');
            if (!table) return;

            const status = checkAll.dataset.checklistCheckAll;
            const inputs = table.querySelectorAll('tbody input[type="radio"]');

            inputs.forEach((input) => {
                if (input.value !== status) return;

                input.checked = true;
                // Beri tahu Alpine (bila ada) dan listener lain bahwa nilai berubah.
                input.dispatchEvent(new Event('change', { bubbles: true }));
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    </script>
    @endpush
    @endonce
</x-card>
