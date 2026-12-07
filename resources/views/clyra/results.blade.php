<x-clyra-layout title="成绩汇总"><h1>成绩汇总</h1><section class="panel table-wrap"><table><thead><tr><th>赛事</th><th>匿名编号</th><th>进度</th><th>平均分</th></tr></thead><tbody>
@foreach($entries as $entry)<tr><td>{{ $entry->name }}</td><td><a href="{{ route('manage.entry',$entry->id) }}">{{ $entry->current_code }}</a></td><td>{{ $entry->completed }} / {{ $entry->required_tasks }}</td><td>{{ $entry->completed==$entry->required_tasks ? round($entry->average,2) : '待评齐' }}</td></tr>@endforeach
</tbody></table><x-clyra-pages :items="$entries"/></section></x-clyra-layout>
