@extends('layouts.admin-app')

@section('css')
    @vite('resources/css/admin/attendance-detail.css')
@endsection

@section('content')
    <div class="detail__content">
        <div class="detail__header">
            <h1 class="content__header--item">勤怠詳細</h1>
        </div>
        <form class="form" action="{{ url('/admin/attendance/' . $attendanceRecord['id']) }}" method="post">
            @csrf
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
                            <input class="form__input" id="clock_in_at" type="text" name="clock_in_at"
                                value="{{ $detail['clock_in_at'] }}">
                            <p>〜</p>
                            <input class="form__input" type="text" name="clock_out_at"
                                value="{{ $detail['clock_out_at'] }}">
                        </div>
                    </div>

                    <div class="error-message">
                        <div></div>
                        <div class="error-message__item">
                            @error('clock_in_at')
                                {{ $message }}
                            @enderror
                            @error('clock_out_at')
                                {{ $message }}
                            @enderror
                        </div>
                    </div>

                    {{-- 休憩は「休憩」「休憩2」「休憩3」…とセクションを分けて表示 --}}
                    @php
                        $breaks = (isset($detail['breaks']) && is_array($detail['breaks']))
                            ? $detail['breaks'] : [];
                    @endphp
                    @foreach($breaks as $index => $break)
                        <div class="form__group">
                            <label class="form__header">{{ $index === 0 ? '休憩' : '休憩' . ($index + 1) }}</label>
                            <div class="form__input-group">
                                <input class="form__input" type="text" name="breaks[{{ $index }}][started_at]"
                                    value="{{ $break['started_at'] ?? '' }}">
                                <p>〜</p>
                                <input class="form__input" type="text" name="breaks[{{ $index }}][ended_at]"
                                    value="{{ $break['ended_at'] ?? '' }}">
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
                    @php $newBreakIndex = count($breaks); @endphp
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
                            <textarea class="form__textarea" name="comment" id="comment">{{ $detail['comment'] }}</textarea>
                        </div>
                    </div>
                    <div class="error-message">
                        <div></div>
                        <div class="error-message__item">
                            @error ('comment')
                                {{ $message }}
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form__button">
                    <button class="form__button--submit" type="submit">修正</button>
                </div>
        </form>
    </div>
@endsection
