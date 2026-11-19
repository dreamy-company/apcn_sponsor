{{--
    Deal asset upload form: file picker (whitelisted types), an optional name
    per selected file, and the upload button. The button waits for both the
    temporary upload and the submit action.

    <x-asset-uploader model="assets" names-model="assetNames" action="uploadAssets" :files="$assets" />
    <x-asset-uploader :model="'dealAssets.'.$deal->id" :names-model="'dealAssetNames.'.$deal->id"
                      :action="'uploadAssets('.$deal->id.')'" :files="$dealAssets[$deal->id] ?? []" compact />
--}}
@props([
    'model',
    'namesModel',
    'action',
    'files' => [],
    'hint' => null,
    'compact' => false,
])

<form wire:submit="{{ $action }}" {{ $attributes->class(['space-y-3']) }}>
    <div class="flex flex-wrap items-end gap-3">
        <x-file
            wire:model="{{ $model }}"
            multiple
            :accept="\App\Models\DealAsset::acceptAttribute()"
            :hint="$hint"
            :class="$compact ? 'max-w-xs grow' : 'max-w-md grow'"
        />
        <x-button
            :label="__('Upload')"
            icon="o-arrow-up-tray"
            type="submit"
            :class="$compact ? 'btn-primary btn-sm' : 'btn-primary'"
            :spinner="$action.', '.$model"
        />
    </div>

    @if (! empty($files))
        <div class="space-y-2 rounded-box border border-base-300 p-3">
            <p class="text-xs font-semibold text-base-content/60">{{ __('Name each file (optional)') }}</p>
            @foreach ($files as $i => $file)
                <div class="flex items-center gap-3" wire:key="{{ $model }}-name-{{ $i }}">
                    <x-input
                        wire:model="{{ $namesModel }}.{{ $i }}"
                        :placeholder="$file->getClientOriginalName()"
                        :aria-label="__('Name for :file', ['file' => $file->getClientOriginalName()])"
                        class="grow"
                    />
                    <span class="shrink-0 text-xs text-base-content/50">{{ $file->getClientOriginalName() }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @error($model.'.*') <div class="mt-1 text-error">{{ $message }}</div> @enderror
</form>
