@extends('layouts.admin-app')

@section('css')
@vite('resources/css/admin/correction-request-approval.css')
@endsection

@section('content')
<div class="detail__content">
    <div class="detail__header">
        <h1 class="content__header--item">勤怠詳細</h1>
    </div>
    <form class="applied-form" action="{{ url('/stamp_correction_request/approve/' . $correctionRequest['id']) }}" method="post">
        @csrf
        <div class="applied-form__content">
            <div class="applied-form__group">
                <label class="applied-form__header">名前</label>
                <div class="applied-form__input-group">
                    <input class="applied-form__input" type="text" value="{{ $user->name }}" readonly>
                </div>
            </div>
            <div class="applied-form__group">
                <label class="applied-form__header">日付</label>
                <div class="applied-form__input-group">
                    <input class="applied-form__input" type="text" value="{{ $correctionRequest->attendanceRecord->worked_on->format('Y年') }}" readonly>
                    <input class="applied-form__input"  type="text"  value="{{ $correctionRequest->attendanceRecord->worked_on->format('n月j日') }}" readonly>
                </div>
            </div>
            <div class="applied-form__group">
                <label class="applied-form__header">出勤・退勤</label>
                <div class="applied-form__input-group">
                    <input class="applied-form__input" type="text" value="{{ \Carbon\Carbon::parse($correctionRequest->clock_in_at)->format('H:i') }}" readonly>
                    <p class="wavy-line">〜</p>
                    <input class="applied-form__input" type="text" value="{{ \Carbon\Carbon::parse($correctionRequest->clock_out_at)->format('H:i') }}" readonly>
                </div>
            </div>
            {{-- 休憩は「休憩」「休憩2」「休憩3」…とセクションを分けて表示 --}}
            @foreach($correctionRequest->breaks as $index => $break)
                <div class="applied-form__group">
                    <label class="applied-form__header">{{ $index === 0 ? '休憩' : '休憩' . ($index + 1) }}</label>
                    <div class="applied-form__input-group">
                        <input class="applied-form__input readonly" type="text"
                            value="{{ \Carbon\Carbon::parse($break->started_at)->format('H:i') }}" readonly>
                        <p>〜</p>
                        <input class="applied-form__input readonly" type="text"
                            value="{{ $break->ended_at ? \Carbon\Carbon::parse($break->ended_at)->format('H:i') : '' }}" readonly>
                    </div>
                </div>
            @endforeach
            {{-- Figma に合わせ、末尾に空の休憩スロットを1つ表示 --}}
            <div class="applied-form__group">
                <label class="applied-form__header">{{ $correctionRequest->breaks->count() === 0 ? '休憩' : '休憩' . ($correctionRequest->breaks->count() + 1) }}</label>
                <div class="applied-form__input-group">
                    <input class="applied-form__input readonly" type="text" value="" readonly>
                    <p>〜</p>
                    <input class="applied-form__input readonly" type="text" value="" readonly>
                </div>
            </div>
            <div class="applied-form__group">
                <label class="applied-form__header">備考</label>
                <div class="applied-form__input-group">
                    <textarea class="applied-form__textarea" readonly>{{ $correctionRequest->comment }}</textarea>
                </div>
            </div>
        </div>
        <div class="applied-form__button">
            @if ($correctionRequest->status === \App\Models\CorrectionRequest::STATUS_PENDING)
            <button class="applied-form__button--submit" type="submit">承認</button>
            @elseif ($correctionRequest->status === \App\Models\CorrectionRequest::STATUS_APPROVED)
            <p class="applied-form__item">承認済み</p>
            @endif
        </div>
    </form>
</div>
@endsection
