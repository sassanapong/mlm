{{-- ติ๊กเมนูที่ตำแหน่งนี้เห็น/ใช้ได้ | $selected = รายการ key, $idp = prefix ของ id --}}
<div class="ps-tree">
    @foreach($catalog as $gi => $g)
        @php $gid = $idp . '-g' . $gi; $allOn = count(array_diff(array_column($g['items'], 'key'), $selected)) === 0; @endphp
        <div class="ps-grp" data-grp>
            <label class="ps-grp-h"><input type="checkbox" class="ps-all" {{ $allOn ? 'checked' : '' }}> <b>{{ $g['label'] }}</b> <small>เลือกทั้งกลุ่ม</small></label>
            <div class="ps-items">
                @foreach($g['items'] as $it)
                    <label class="ps-it"><input type="checkbox" class="ps-m" name="menus[]" value="{{ $it['key'] }}" {{ in_array($it['key'], $selected, true) ? 'checked' : '' }}> {{ $it['label'] }}</label>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
