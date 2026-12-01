{{-- MODALS FOR OPD DASHBOARD: ใช้แบบเดียวกันทุกตัว --}}
@include('layouts.partials.opd_today_modal', ['id' => 'VisitDetailModal', 'title' => 'ผู้ป่วยนอก OPD วันนี้', 'icon' => 'fa-user-group', 'columns' => [['Visit OP', 'visit_total_op', '#2563eb'], ['Visit PP', 'visit_total_pp', '#0891b2'], ['ปิดสิทธิ สปสช.', 'visit_endpoint', '#059669']]])
@include('layouts.partials.opd_today_modal', ['id' => 'DentDetailModal', 'title' => 'ทันตกรรม วันนี้', 'icon' => 'fa-tooth', 'columns' => [['Visit', 'visit_dent', '#ab47bc']]])
@include('layouts.partials.opd_today_modal', ['id' => 'PhyDetailModal', 'title' => 'กายภาพบำบัด วันนี้', 'icon' => 'fa-person-walking', 'columns' => [['Visit', 'visit_physic', '#f4511e']]])
@include('layouts.partials.opd_today_modal', ['id' => 'AncDetailModal', 'title' => 'ฝากครรภ์ (ANC) วันนี้', 'icon' => 'fa-person-pregnant', 'columns' => [['Visit', 'visit_anc', '#d81b60']]])
@include('layouts.partials.opd_today_modal', ['id' => 'HmDetailModal', 'title' => 'การแพทย์แผนไทย วันนี้', 'icon' => 'fa-leaf', 'columns' => [['Visit', 'visit_healthmed', '#00897b']]])
@include('layouts.partials.opd_today_modal', ['id' => 'TeleDetailModal', 'title' => 'การแพทย์ทางไกล วันนี้', 'icon' => 'fa-video', 'columns' => [['Visit', 'visit_telehealth', '#0097a7']]])
@include('layouts.partials.opd_today_modal', ['id' => 'OappDetailModal', 'title' => 'นัดหมายออนไลน์ วันนี้', 'icon' => 'fa-calendar-days', 'columns' => [['จองคิวนัดหมาย', 'visit_moph_oapp_booking', '#43a047'], ['เข้ารับบริการ', 'visit_moph_oapp', '#2563eb']]])
