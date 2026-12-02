{{--
    จัดการ Stock สินค้า (ใช้ทั้งฟอร์มเพิ่ม และแก้ไขสินค้า)
    @include('backend.product._stock_items', ['prefix' => 'add' | 'edit'])

    สินค้า 1 ชุด ประกอบด้วยวัตถุดิบ/SKU อะไร กี่ชิ้น เช่น XL9 แบบลัง = MDK001 กาแฟภีม 39in1 × 20 ห่อ
    รายการ SKU มาจากหน้า จัดการสินค้า > วัตถุดิบ (ที่เดียว) — ยอดคงเหลือนับที่ SKU
--}}
<div class="col-span-12">
    <div class="stock-box" id="stock_box_{{ $prefix }}" data-prefix="{{ $prefix }}">
        {{-- ส่งไปเมื่อโหลดข้อมูลสต็อกเสร็จแล้วเท่านั้น (กันบันทึกทับด้วยค่าว่าง) --}}
        <input type="hidden" name="stock_section" value="1" class="stock-section-flag" disabled>
        <div class="stock-box__head">
            <div class="stock-box__title">
                <i data-lucide="layers" class="w-4 h-4 mr-2"></i> จัดการ Stock สินค้า
            </div>
            <label class="stock-box__auto" title="เมื่อลูกค้าชำระเงิน ระบบจะตัดสต็อก SKU ตามจำนวนในชุดให้อัตโนมัติ และไม่ให้สั่งเกินสต็อก">
                <input type="checkbox" name="stock_auto_deduct" value="1" class="form-check-input stock-auto">
                <span>ตัดสต็อกอัตโนมัติ</span>
            </label>
        </div>

        <div class="stock-box__hint">
            เลือกวัตถุดิบ/SKU และจำนวนที่อยู่ใน 1 ชุด เช่น <b>MDK001</b> กาแฟภีม 39in1 จำนวน <b>20</b> ห่อ
            เพื่อใช้ตัดสต็อก สะสมยอด และสรุปยอด —
            ยังไม่มีในรายการ? เพิ่มที่ <a href="{{ route('materials') }}" target="_blank" class="text-primary">จัดการสินค้า &gt; วัตถุดิบ / SKU</a>
            แล้วกด <a href="javascript:;" class="text-primary stock-refresh">โหลดรายการใหม่</a>
        </div>

        <div class="stock-rows"></div>

        <button type="button" class="btn btn-outline-secondary btn-sm mt-2 stock-add-row">
            <i data-lucide="plus-circle" class="w-4 h-4 mr-1"></i> เพิ่ม SKU / สินค้าในชุด
        </button>

        <div class="stock-box__summary">
            <div class="stock-stat">
                <div class="stock-stat__num stock-sets">-</div>
                <div class="stock-stat__label">ขายได้ (ชุด)</div>
            </div>
            <div class="stock-stat">
                <div class="stock-stat__num stock-low text-warning">0</div>
                <div class="stock-stat__label">SKU ใกล้หมด</div>
            </div>
            <div class="stock-stat">
                <div class="stock-stat__num stock-out text-danger">0</div>
                <div class="stock-stat__label">SKU หมด</div>
            </div>
        </div>
        <div class="stock-box__foot">
            เพิ่ม/ลดสต็อกที่เมนู <a href="{{ route('receive') }}" target="_blank" class="text-primary">รับเข้าสินค้า</a> /
            <a href="{{ route('takeout') }}" target="_blank" class="text-primary">ออกสินค้า</a> /
            <a href="{{ route('purchase_orders') }}" target="_blank" class="text-primary">ใบสั่งซื้อ (PO)</a> ·
            ดูภาพรวมที่ <a href="{{ route('stock_summary') }}" target="_blank" class="text-primary">สรุปสต็อก</a>
        </div>
    </div>
</div>
