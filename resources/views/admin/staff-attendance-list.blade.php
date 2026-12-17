@extends('layouts.admin-app')

@section('css')
@vite('resources/css/admin/staff-attendance-list.css')
@endsection

@section('content')
<div class="attendance-list__content">
    <div class="content__header">
        <h1 class="content__header--item">{{ $user->name }}さんの勤怠</h1>
    </div>
    <div class="content__menu">
        <a class="previous-month" href="?month={{ $previousMonth }}">前月</a>
        <p class="current-month">{{ $month->format('Y/m') }}</p>
        <a class="next-month" href="?month={{ $nextMonth }}">翌月</a>
    </div>
    <table class="table">
        <tr class="table__row">
            <th class="table__header">
                <p class="table__header--item">日付</p>
            </th>
            <th class="table__header">
                <p class="table__header--item">出勤</p>
            </th>
            <th class="table__header">
                <p class="table__header--item">退勤</p>
            </th>
            <th class="table__header">
                <p class="table__header--item">休憩</p>
            </th>
            <th class="table__header">
                <p class="table__header--item">合計</p>
            </th>
            <th class="table__header">
                <p class="table__header--item">詳細</p>
            </th>
        </tr>
        @foreach ($attendanceRows as $attendanceRow)
        <tr class="table__row">
            <td class="table__description">
                <p class="table__description--item">{{ $attendanceRow['date'] }}</p>
            </td>
            <td class="table__description">
                <p class="table__description--item">{{ $attendanceRow['clock_in_at'] }}</p>
            </td>
            <td class="table__description">
                <p class="table__description--item">{{ $attendanceRow['clock_out_at'] }}</p>
            </td>
            <td class="table__description">
                <p class="table__description--item">{{ $attendanceRow['total_break_time'] ? \Carbon\Carbon::parse($attendanceRow['total_break_time'])->format('G:i') : '' }}</p>
            </td>
            <td class="table__description">
                <p class="table__description--item">{{ $attendanceRow['total_time'] ? \Carbon\Carbon::parse($attendanceRow['total_time'])->format('G:i') : '' }}</p>
            </td>
            <td class="table__description">
                @if (!empty($attendanceRow['id']))
                <a class="table__item--detail-link" href="{{ url('/admin/attendance/' . $attendanceRow['id']) }}">詳細</a>
                @endif
            </td>
        </tr>
        @endforeach
    </table>
    <div class="csv-button">
        <form action="/export" method="post">
            @csrf
            <input type="hidden" name="user_id" value="{{ $user->id }}">
            <input type="hidden" name="year_month" value="{{ $month->format('Y-m') }}">
            <input class="csv-button__submit" type="submit" value="CSV出力">
        </form>
    </div>
</div>
@endsection
