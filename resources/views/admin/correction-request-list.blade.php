@extends('layouts.admin-app')

@section('css')
@vite('resources/css/admin/correction-request-list.css')
@endsection

@section('content')
<div class="correction-request-list__content">
    <div class="content__header">
        <h1 class="content__header--item">申請一覧</h1>
    </div>
    <div class="correction-request__tab">
        <input class="correction-request__tab--input correction-request__tab--input--pending" id="pending-tab" type="radio" name="tab_item" checked>
        <label class="correction-request__tab--label" for="pending-tab">承認待ち</label>
        <input class="correction-request__tab--input correction-request__tab--input--approved" id="approved-tab" type="radio" name="tab_item">
        <label class="correction-request__tab--label" for="approved-tab">承認済み</label>
        <div class="tab__content tab__content--pending">
            <table class="table">
                <tr class="table__row">
                    <th class="table__header">
                        <p class="table__header--item">状態</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">名前</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">対象日時</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">申請理由</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">申請日時</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">詳細</p>
                    </th>
                </tr>
                @foreach ($correctionRequests as $correctionRequest)
                @if ($correctionRequest->status === \App\Models\CorrectionRequest::STATUS_PENDING)
                <tr class="table__row">
                    <td class="table__description">
                        <p class="table__description--item">{{ $correctionRequest->statusLabel() }}</p>
                    </td>
                    <td class="table__description">
                        <p class="table__description--item">{{ $correctionRequest->attendanceRecord->user->name }}</p>
                    </td>
                    <td class="table__description">
                        <p class="table__description--item">{{ \Carbon\Carbon::parse($correctionRequest->attendanceRecord->worked_on)->format('Y/m/d') }}</p>
                    </td>
                    <td class="table__description">
                        <p class="table__description--item">{{ $correctionRequest->comment }}</p>
                    </td>
                    <td class="table__description">
                        <p class="table__description--item">{{ \Carbon\Carbon::parse($correctionRequest->created_at)->format('Y/m/d') }}</p>
                    </td>
                    <td class="table__description">
                        <a class="table__item--detail-link" href="{{ url('/stamp_correction_request/approve/' . $correctionRequest['id']) }}">詳細</a>
                    </td>
                </tr>
                @endif
                @endforeach
            </table>
        </div>
        <div class="tab__content tab__content--approved">
            <table class="table">
                <tr class="table__row">
                    <th class="table__header">
                        <p class="table__header--item">状態</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">名前</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">対象日時</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">申請理由</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">申請日時</p>
                    </th>
                    <th class="table__header">
                        <p class="table__header--item">詳細</p>
                    </th>
                </tr>
                @foreach ($correctionRequests as $correctionRequest)
                @if ($correctionRequest->status === \App\Models\CorrectionRequest::STATUS_APPROVED)
                <tr class="table__row">
                    <td class="table__description">
                        <p class="table__description--item">{{ $correctionRequest->statusLabel() }}</p>
                    </td>
                    <td class="table__description">
                        <p class="table__description--item">{{ $correctionRequest->attendanceRecord->user->name }}</p>
                    </td>
                    <td class="table__description">
                        <p class="table__description--item">{{ \Carbon\Carbon::parse($correctionRequest->attendanceRecord->worked_on)->format('Y/m/d') }}</p>
                    </td>
                    <td class="table__description">
                        <p class="table__description--item">{{ $correctionRequest->comment }}</p>
                    </td>
                    <td class="table__description">
                        <p class="table__description--item">{{ \Carbon\Carbon::parse($correctionRequest->created_at)->format('Y/m/d') }}</p>
                    </td>
                    <td class="table__description">
                        <a class="table__item--detail-link" href="{{ url('/stamp_correction_request/approve/' . $correctionRequest['id']) }}">詳細</a>
                    </td>
                </tr>
                @endif
                @endforeach
            </table>
        </div>
    </div>
</div>
@endsection
