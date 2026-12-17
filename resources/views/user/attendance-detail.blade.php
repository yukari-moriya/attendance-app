@extends('layouts.app')

@section('css')
    @vite('resources/css/user/attendance-detail.css')
@endsection

@section('content')
    <div class="detail__content">
        <div class="detail__header">
            <h1 class="content__header--item">勤怠詳細</h1>
        </div>
        <form class="form" action="{{ url('/attendance/detail/' . $attendanceRecord['id']) }}" method="post">
            @csrf

            @if (! $hasPendingCorrectionRequest)
                {{-- 承認待ちが無い場合：修正フォーム --}}
                <div class="form__content">
                    <div class="form__group">
                        <label class="form__header" for="name">名前</label>
                        <div class="form__input-group">
                            <input class="form__input form__input--name" id="name" type="text" value="{{ $user->name }}"
                                readonly>
                        </div>
                    </div>

                    <div class="form__group">
                        <label class="form__header">日付</label>
                        <div class="form__input-group">
                            {{-- 日付は表示のみ（修正不可）。名前欄と同様に枠線（border）を外す --}}
                            <input class="form__input form__input--date" type="text" value="{{ $detail['year'] }}" readonly>
                            <input class="form__input form__input--date" type="text" value="{{ $detail['date'] }}" readonly>
                        </div>
                    </div>

                    <div class="form__group">
                        <label class="form__header" for="clock_in_at">出勤・退勤</label>
                        <div class="form__input-group">
                            <input class="form__input" id="clock_in_at" type="text" name="clock_in_at" value="{{ $detail['clock_in_at'] }}">
                            <p>〜</p>
                            <input class="form__input" type="text" name="clock_out_at" value="{{ $detail['clock_out_at'] }}">
                        </div>
                    </div>

                    <div class="error-message">
                        <div></div>
                        <div class="error-message__item">
                            @error('clock_in_at') {{ $message }} @enderror
                            @error('clock_out_at') {{ $message }} @enderror
                        </div>
                    </div>

                    {{-- 休憩は「休憩」「休憩2」…とセクション分け表示。エラーは各行の入力欄の直下に個別表示する --}}
                    @foreach($detail['breaks'] as $index => $break)
                        <div class="form__group">
                            <label class="form__header">{{ $index === 0 ? '休憩' : '休憩' . ($index + 1) }}</label>
                            <div class="form__input-group">
                                <input class="form__input" type="text" name="breaks[{{ $index }}][started_at]" value="{{ $break['started_at'] }}">
                                <p>〜</p>
                                <input class="form__input" type="text" name="breaks[{{ $index }}][ended_at]" value="{{ $break['ended_at'] }}">
                            </div>
                        </div>
                        <div class="error-message">
                            <div></div>
                            <div class="error-message__item">
                                @error('breaks.' . $index . '.started_at')<p>{{ $message }}</p>@enderror
                                @error('breaks.' . $index . '.ended_at')<p>{{ $message }}</p>@enderror
                            </div>
                        </div>
                    @endforeach
                    {{-- 新しい休憩を追加できるよう末尾に空欄を1つ用意 --}}
                    @php $newBreakIndex = count($detail['breaks']); @endphp
                    <div class="form__group">
                        <label class="form__header">{{ $newBreakIndex === 0 ? '休憩' : '休憩' . ($newBreakIndex + 1) }}</label>
                        <div class="form__input-group">
                            <input class="form__input" type="text" name="breaks[{{ $newBreakIndex }}][started_at]" value="">
                            <p>〜</p>
                            <input class="form__input" type="text" name="breaks[{{ $newBreakIndex }}][ended_at]" value="">
                        </div>
                    </div>
                    <div class="error-message">
                        <div></div>
                        <div class="error-message__item">
                            @error('breaks.' . $newBreakIndex . '.started_at')<p>{{ $message }}</p>@enderror
                            @error('breaks.' . $newBreakIndex . '.ended_at')<p>{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="form__group">
                        <label class="form__header" for="comment">備考</label>
                        <div class="form__input-group">
                            <input class="form__textarea" id="comment" name="comment" value="{{ $detail['comment'] }}">
                        </div>
                    </div>

                    <div class="error-message">
                        <div></div>
                        <div class="error-message__item">
                            @error('comment') {{ $message }} @enderror
                        </div>
                    </div>
                </div>

                <div class="form__button">
                    <button class="form__button--submit" type="submit">修正</button>
                </div>

            @else
                {{-- 承認待ちあり：閲覧のみ --}}
                <div class="form__content">
                    <div class="form__group">
                        <label class="form__header">名前</label>
                        <div class="form__input-group">
                            <input class="form__input form__input--name readonly" type="text" value="{{ $user->name }}"
                                readonly>
                        </div>
                    </div>

                    <div class="form__group">
                        <label class="form__header">日付</label>
                        <div class="form__input-group">
                            <input class="form__input readonly" type="text" value="{{ $detail['year'] }}" readonly>
                            <input class="form__input readonly" type="text" value="{{ $detail['date'] }}" readonly>
                        </div>
                    </div>

                    <div class="form__group">
                        <label class="form__header">出勤・退勤</label>
                        <div class="form__input-group">
                            <input class="form__input readonly" type="text" value="{{ $detail['clock_in_at'] }}" readonly>
                            <p>〜</p>
                            <input class="form__input readonly" type="text" value="{{ $detail['clock_out_at'] }}" readonly>
                        </div>
                    </div>

                    {{-- 休憩は「休憩」「休憩2」「休憩3」…とセクションを分けて表示 --}}
                    @foreach($detail['breaks'] as $index => $break)
                        <div class="form__group">
                            <label class="form__header">{{ $index === 0 ? '休憩' : '休憩' . ($index + 1) }}</label>
                            <div class="form__input-group">
                                <input class="form__input readonly" type="text"
                                    value="{{ $break['started_at'] }}" readonly>
                                <p>〜</p>
                                <input class="form__input readonly" type="text"
                                    value="{{ $break['ended_at'] }}" readonly>
                            </div>
                        </div>
                    @endforeach

                    <div class="form__group">
                        <label class="form__header">備考</label>
                        <div class="form__input-group">
                            <input class="form__textarea readonly" value="{{ $detail['comment'] }}"
                                readonly></input>
                        </div>
                    </div>
                </div>

                <div class="form__button">
                    <p class="readonly-message">承認待ちのため修正できません</p>
                </div>
            @endif

        </form>
    </div>
@endsection
