@props(['id', 'title', 'action', 'submit', 'color' => 'primary'])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="{{ $action }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $id }}-title">{{ $title }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('关闭') }}">&times;</button>
            </div>
            <div class="modal-body text-break">{{ $slot }}</div>
            <div class="modal-footer">
                <button class="btn btn-default" type="button" data-dismiss="modal">{{ __('取消') }}</button>
                <button class="btn btn-{{ $color }}">{{ $submit }}</button>
            </div>
        </form>
    </div>
</div>
