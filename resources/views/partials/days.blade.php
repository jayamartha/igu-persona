@if($d === null)<span class="b-gray">–</span>
@elseif($d < 0)<span class="b-red">Lewat {{ abs($d) }} hr</span>
@elseif($d <= 30)<span class="b-red">{{ $d }} hari</span>
@elseif($d <= 90)<span class="b-yellow">{{ $d }} hari</span>
@else<span class="b-green">{{ $d }} hari</span>@endif
