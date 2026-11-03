@extends('layouts.pharmacy')

@section('title', 'Home')

@section('content')
<div class="dashboard-wrap pharmacy-dashboard-view">
    <div class="dashboard-grid">
        @foreach ($cards as $card)
            <article class="pharmacy-premium-card {{ $card['accent'] }}">
                <div class="card-content-wrapper">
                    <div class="premium-card-header">
                        <div class="premium-card-icon-wrap">
                            <i class="fa {{ $card['icon'] }} premium-card-icon"></i>
                        </div>
                        <h2 class="premium-card-title">{{ strtoupper($card['name']) }}</h2>
                    </div>
                    <p class="premium-card-count">{{ $card['count_display'] }}</p>
                    @if (! empty($card['secondary_lines']))
                        <dl class="premium-card-breakdown">
                            @foreach ($card['secondary_lines'] as $line)
                                <div class="premium-card-breakdown-row">
                                    <dt>{{ $line['label'] }}</dt>
                                    <dd>{{ $line['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($card['detail_route'])
                        <a class="premium-card-btn" href="{{ $card['detail_route'] }}">View Details</a>
                    @else
                        <span class="premium-card-btn muted">Coming soon</span>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</div>
@endsection
