{{-- $steps: from OrderTimeline. --}}
@props(['steps'])
@use('App\Modules\Ordering\Presentation\Support\OrderTimeline')
<ol {{ $attributes->class('space-y-4') }}>
    @foreach ($steps as $step)
        <li class="flex items-start gap-3" @if ($step['state'] === OrderTimeline::CURRENT) aria-current="step" @endif>
            <span @class([
                'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2',
                'border-accent-600 bg-accent-600 text-white' => $step['state'] === OrderTimeline::DONE,
                'border-brand-600 bg-white' => $step['state'] === OrderTimeline::CURRENT,
                'border-line bg-white' => $step['state'] === OrderTimeline::TO_COME,
            ])>
                @if ($step['state'] === OrderTimeline::DONE)
                    <x-icon name="check" class="h-4 w-4" />
                @elseif ($step['state'] === OrderTimeline::CURRENT)
                    <span class="h-2.5 w-2.5 rounded-full bg-brand-600"></span>
                @endif
            </span>
            <div>
                <p @class(['font-semibold' => $step['state'] !== OrderTimeline::TO_COME, 'text-muted' => $step['state'] === OrderTimeline::TO_COME])>{{ $step['label'] }}</p>
                @if ($step['at'] !== null)
                    <p class="text-sm text-muted">{{ $step['at'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
