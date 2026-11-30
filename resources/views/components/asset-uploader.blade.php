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
    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
        <x-file
            wire:model="{{ $model }}"
            multiple
            :accept="\App\Models\DealAsset::acceptAttribute()"
            :hint="$hint"
            :class="$compact ? 'w-full sm:max-w-xs sm:grow' : 'w-full sm:max-w-md sm:grow'"
        />
        <x-button
            :label="__('Upload')"
            icon="o-arrow-up-tray"
            type="submit"
            :class="$compact ? 'btn-primary btn-sm w-full sm:w-auto' : 'btn-primary w-full sm:w-auto'"
            :spinner="$action.', '.$model"
        />
    </div>

    @if (! empty($files))
        <div class="space-y-2 rounded-box border border-base-300 p-3">
            <p class="text-xs font-semibold text-base-content/60">{{ __('Name each file (optional)') }}</p>
            @foreach ($files as $i => $file)
                <div class="flex flex-col gap-1.5 sm:flex-row sm:items-center sm:gap-3" wire:key="{{ $model }}-name-{{ $i }}">
                    <x-input
                        wire:model="{{ $namesModel }}.{{ $i }}"
                        :placeholder="$file->getClientOriginalName()"
                        :aria-label="__('Name for :file', ['file' => $file->getClientOriginalName()])"
                        class="w-full sm:grow"
                    />
                    <span class="truncate text-xs text-base-content/50 sm:max-w-[14rem] sm:shrink-0">{{ $file->getClientOriginalName() }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @error($model.'.*') <div class="mt-1 text-error">{{ $message }}</div> @enderror
</form>
