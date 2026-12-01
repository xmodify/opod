<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

// ใช้ Carbon ของ Laravel เพื่อความยืดหยุ่น (แทน date('Y-m-d'))
use Carbon\Carbon;

class DashboardOPDController extends Controller
{
    public function index(Request $request)
    {
        $budget_year_select = DB::table('budget_year')
            ->select('LEAVE_YEAR_ID', 'LEAVE_YEAR_NAME')
            ->orderByDesc('LEAVE_YEAR_ID')
            ->limit(5)
            ->get();
        $budget_year_now = DB::table('budget_year')
            ->whereDate('DATE_END', '>=', date('Y-m-d'))
            ->whereDate('DATE_BEGIN', '<=', date('Y-m-d'))
            ->value('LEAVE_YEAR_ID');       
        $budget_year = $request->budget_year ?: $budget_year_now;
        $year_data = DB::table('budget_year')
            ->whereIn('LEAVE_YEAR_ID', [$budget_year, $budget_year - 4])
            ->pluck('DATE_BEGIN', 'LEAVE_YEAR_ID');
        $start_date   = $year_data[$budget_year]     ?? null;
        $start_date_y = $year_data[$budget_year - 4] ?? null;
        $end_date = DB::table('budget_year')
            ->where('LEAVE_YEAR_ID', $budget_year)
            ->value('DATE_END');

        $today = Carbon::today()->toDateString(); // ได้รูปแบบ YYYY-MM-DD เช่น 2025-10-07
           if ($today > $end_date) {
                $calc_end_date = $end_date; // ถ้าเลยปีงบแล้วใช้วันสิ้นสุดปีงบ
            } else {
                $calc_end_date = $today; // ถ้ายังอยู่ในปีงบ ใช้วันปัจจุบัน
            }
        //คำนวณจำนวนวันตั้งแต่ต้นปีงบ (1 ต.ค.) ถึงวันปัจจุบัน
        $diff_days = Carbon::parse($start_date)->diffInDays(Carbon::parse($calc_end_date)) + 1;

        $total = DB::table('opd')
            ->whereBetween('vstdate', [$today, $today])
            ->selectRaw("
                COALESCE(SUM(visit_total),0)                AS visit_total,
                COALESCE(SUM(visit_total_op),0)             AS visit_total_op,
                COALESCE(SUM(visit_total_pp),0)             AS visit_total_pp, 
                COALESCE(SUM(visit_endpoint),0)             AS visit_endpoint,
                COALESCE(SUM(visit_healthmed),0)            AS visit_healthmed, 
                COALESCE(SUM(visit_dent),0)                 AS visit_dent, 
                COALESCE(SUM(visit_physic),0)               AS visit_physic, 
                COALESCE(SUM(visit_anc),0)                  AS visit_anc, 
                COALESCE(SUM(visit_telehealth),0)           AS visit_telehealth, 
                COALESCE(SUM(visit_moph_oapp_booking),0)    AS visit_moph_oapp_booking,
                COALESCE(SUM(visit_moph_oapp),0)            AS visit_moph_oapp,
                COALESCE(SUM(visit_ucs_incup),0)            AS visit_ucs_incup, 
                COALESCE(SUM(visit_ucs_outprov),0)          AS visit_ucs_outprov,
                COALESCE(SUM(visit_ofc),0)                  AS visit_ofc,
                COALESCE(SUM(visit_lgo),0)                  AS visit_lgo,
                COALESCE(SUM(visit_sss),0)                  AS visit_sss,
                COALESCE(SUM(visit_pay),0)                  AS visit_pay
            ")->first();

        // ส่งเป็น array ใช้ง่าย ๆ ใน Blade
        $card = [
            'visit_total'                   => (int)($total->visit_total ?? 0),
            'visit_total_op'                => (int)($total->visit_total_op ?? 0),
            'visit_total_pp'                => (int)($total->visit_total_pp ?? 0), 
            'visit_endpoint'                => (int)($total->visit_endpoint ?? 0),
            'visit_healthmed'               => (int)($total->visit_healthmed ?? 0), 
            'visit_dent'                    => (int)($total->visit_dent ?? 0), 
            'visit_physic'                  => (int)($total->visit_physic ?? 0), 
            'visit_anc'                     => (int)($total->visit_anc ?? 0), 
            'visit_telehealth'              => (int)($total->visit_telehealth ?? 0), 
            'visit_moph_oapp_booking'       => (int)($total->visit_moph_oapp_booking ?? 0),
            'visit_moph_oapp'               => (int)($total->visit_moph_oapp ?? 0),
            'visit_ucs_incup'               => (int)($total->visit_ucs_incup ?? 0),
            'visit_ucs_outprov'             => (int)($total->visit_ucs_outprov ?? 0),
            'visit_ofc'                     => (int)($total->visit_ofc ?? 0),            
            'visit_lgo'                     => (int)($total->visit_lgo ?? 0),           
            'visit_sss'                     => (int)($total->visit_sss ?? 0),           
            'visit_pay'                     => (int)($total->visit_pay ?? 0),          
        ];

        $hospitalSummary = DB::table('opd')
            ->join('hospital_config', 'opd.hospcode', '=', 'hospital_config.hospcode')
            ->join('hospitals', 'opd.hospcode', '=', 'hospitals.hospcode')
            ->where('hospitals.is_admin', '!=', 1)
            ->whereBetween('vstdate', [$today, $today])
            ->select(
                'opd.hospcode',
                'hospital_config.hospname',
                DB::raw('MAX(opd.updated_at) AS last_updated_at'),
                DB::raw('COALESCE(SUM(visit_total),0) AS visit_total'),
                DB::raw('COALESCE(SUM(visit_total_op),0) AS visit_total_op'),
                DB::raw('COALESCE(SUM(visit_total_pp),0) AS visit_total_pp'),   
                DB::raw('COALESCE(SUM(visit_endpoint),0) AS visit_endpoint'),
                DB::raw('COALESCE(SUM(visit_healthmed),0) AS visit_healthmed'),   
                DB::raw('COALESCE(SUM(visit_dent),0) AS visit_dent'),   
                DB::raw('COALESCE(SUM(visit_physic),0) AS visit_physic'),   
                DB::raw('COALESCE(SUM(visit_anc),0) AS visit_anc'),   
                DB::raw('COALESCE(SUM(visit_telehealth),0) AS visit_telehealth'), 
                DB::raw('COALESCE(SUM(visit_moph_oapp_booking),0) AS visit_moph_oapp_booking'),
                DB::raw('COALESCE(SUM(visit_moph_oapp),0) AS visit_moph_oapp'),
                DB::raw('COALESCE(SUM(visit_ucs_incup),0)+COALESCE(SUM(visit_ucs_inprov),0)+COALESCE(SUM(visit_ucs_outprov),0) AS visit_ucs'),
                DB::raw('COALESCE(SUM(inc_ucs_incup),0)+COALESCE(SUM(inc_ucs_inprov),0)+COALESCE(SUM(inc_ucs_outprov),0) AS inc_ucs'),
                DB::raw('COALESCE(SUM(visit_ucs_incup),0) AS visit_ucs_incup'),
                DB::raw('COALESCE(SUM(inc_ucs_incup),0) AS inc_ucs_incup'),
                DB::raw('COALESCE(SUM(visit_ucs_inprov),0) AS visit_ucs_inprov'),
                DB::raw('COALESCE(SUM(inc_ucs_inprov),0) AS inc_ucs_inprov'),
                DB::raw('COALESCE(SUM(visit_ofc),0) AS visit_ofc'),
                DB::raw('COALESCE(SUM(inc_ofc),0) AS inc_ofc'),
                DB::raw('COALESCE(SUM(visit_lgo),0) AS visit_lgo'),
                DB::raw('COALESCE(SUM(inc_lgo),0) AS inc_lgo'),
                DB::raw('COALESCE(SUM(visit_sss),0) AS visit_sss'),
                DB::raw('COALESCE(SUM(inc_sss),0) AS inc_sss'),
                DB::raw('COALESCE(SUM(visit_pay),0) AS visit_pay'),
                DB::raw('COALESCE(SUM(inc_pay),0) AS inc_pay')
            )
            ->groupBy('opd.hospcode', 'hospital_config.hospname')
            ->orderBy('opd.hospcode')
            ->get();

        // ดึงข้อมูลโรงพยาบาลทั้งหมด (ยกเว้น Admin)
        $hospitals_list = DB::table('hospital_config')
            ->join('hospitals', 'hospital_config.hospcode', '=', 'hospitals.hospcode')
            ->where('hospitals.is_admin', '!=', 1)
            ->select('hospital_config.*')
            ->get();

// OPD------------------------------------------------------------------------------------------------------------------

        // ✅ สร้างฟังก์ชันดึงข้อมูลแต่ละ รพ.
        function getHospitalOpdSummary($hospcode, $start_date, $end_date)
        {
            $sql = "
                SELECT MIN(CASE
                    WHEN MONTH(vstdate)=10 THEN CONCAT('ต.ค. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=11 THEN CONCAT('พ.ย. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=12 THEN CONCAT('ธ.ค. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=1  THEN CONCAT('ม.ค. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=2  THEN CONCAT('ก.พ. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=3  THEN CONCAT('มี.ค. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=4  THEN CONCAT('เม.ย. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=5  THEN CONCAT('พ.ค. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=6  THEN CONCAT('มิ.ย. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=7  THEN CONCAT('ก.ค. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=8  THEN CONCAT('ส.ค. ', RIGHT(YEAR(vstdate)+543, 2))
                    WHEN MONTH(vstdate)=9  THEN CONCAT('ก.ย. ', RIGHT(YEAR(vstdate)+543, 2))
                END) AS month, 
                MONTH(MAX(vstdate))             AS month_no,
                SUM(hn_total)                   AS hn_total,
                SUM(visit_total)                AS visit_total,
                SUM(visit_total_op)             AS visit_total_op,
                SUM(visit_total_pp)             AS visit_total_pp,
                SUM(visit_healthmed)            AS visit_healthmed,
                SUM(visit_dent)                 AS visit_dent,
                SUM(visit_physic)               AS visit_physic,
                SUM(visit_anc)                  AS visit_anc,
                SUM(visit_telehealth)           AS visit_telehealth,
                SUM(visit_ucs_incup)            AS visit_ucs_incup,
                SUM(visit_ucs_inprov)           AS visit_ucs_inprov,
                SUM(visit_ucs_outprov)          AS visit_ucs_outprov,
                SUM(visit_ofc)                  AS visit_ofc,
                SUM(visit_bkk)                  AS visit_bkk,
                SUM(visit_bmt)                  AS visit_bmt,
                SUM(visit_sss)                  AS visit_sss,
                SUM(visit_lgo)                  AS visit_lgo,
                SUM(visit_fss)                  AS visit_fss,
                SUM(visit_stp)                  AS visit_stp,
                SUM(visit_pay)                  AS visit_pay,
                SUM(inc_total)                  AS inc_total,
                SUM(inc_lab_total)              AS inc_lab_total,
                SUM(inc_drug_total)             AS inc_drug_total,
                SUM(inc_ucs_incup)              AS inc_ucs_incup,
                SUM(inc_lab_ucs_incup)          AS inc_lab_ucs_incup,
                SUM(inc_drug_ucs_incup)         AS inc_drug_ucs_incup,
                SUM(inc_ucs_inprov)             AS inc_ucs_inprov,
                SUM(inc_lab_ucs_inprov)         AS inc_lab_ucs_inprov,
                SUM(inc_drug_ucs_inprov)        AS inc_drug_ucs_inprov,
                SUM(inc_ucs_outprov)            AS inc_ucs_outprov,
                SUM(inc_lab_ucs_outprov)        AS inc_lab_ucs_outprov,
                SUM(inc_drug_ucs_outprov)       AS inc_drug_ucs_outprov,
                SUM(inc_ofc)                    AS inc_ofc,
                SUM(inc_lab_ofc)                AS inc_lab_ofc,
                SUM(inc_drug_ofc)               AS inc_drug_ofc,
                SUM(inc_bkk)                    AS inc_bkk,
                SUM(inc_lab_bkk)                AS inc_lab_bkk,
                SUM(inc_drug_bkk)               AS inc_drug_bkk,
                SUM(inc_bmt)                    AS inc_bmt,
                SUM(inc_lab_bmt)                AS inc_lab_bmt,
                SUM(inc_drug_bmt)               AS inc_drug_bmt,
                SUM(inc_sss)                    AS inc_sss,
                SUM(inc_lab_sss)                AS inc_lab_sss,
                SUM(inc_drug_sss)               AS inc_drug_sss,
                SUM(inc_lgo)                    AS inc_lgo,
                SUM(inc_lab_lgo)                AS inc_lab_lgo,
                SUM(inc_drug_lgo)               AS inc_drug_lgo,
                SUM(inc_fss)                    AS inc_fss,
                SUM(inc_lab_fss)                AS inc_lab_fss,
                SUM(inc_drug_fss)               AS inc_drug_fss,
                SUM(inc_stp)                    AS inc_stp,
                SUM(inc_lab_stp)                AS inc_lab_stp,
                SUM(inc_drug_stp)               AS inc_drug_stp,
                SUM(inc_pay)                    AS inc_pay,
                SUM(inc_lab_pay)                AS inc_lab_pay,
                SUM(inc_drug_pay)               AS inc_drug_pay
                FROM opd
                WHERE vstdate BETWEEN ? AND ?
                AND hospcode = ?
                GROUP BY YEAR(vstdate), MONTH(vstdate)
                ORDER BY YEAR(vstdate), MONTH(vstdate)
            ";
            
            return collect(DB::select($sql, [$start_date, $end_date, $hospcode]));
        }

        // ✅ ดึงข้อมูลสรุปแบบไดนามิกสำหรับทุก รพ.
        $hospitalData = [];
        foreach ($hospitals_list as $h) {
            $hospitalData[$h->hospcode] = [
                'hospname'  => $h->hospname,
                'update_at' => DB::table('opd')->where('hospcode', $h->hospcode)->max('updated_at'),
                'total'     => getHospitalOpdSummary($h->hospcode, $start_date, $end_date),
            ];
        }

        // ตารางเทียบเลือกดูเฉพาะเดือนได้ (ว่าง = ทั้งปีงบ)
        $month = (int) $request->input('month');
        $month = $month >= 1 && $month <= 12 ? $month : null;
        $latestOpd = DB::table('opd')->max('updated_at');

        // ✅ ส่งไปหน้า view
        return view('dashboard_opd', array_merge(
            $card,
            compact(
                'budget_year_select',
                'budget_year',
                'diff_days',
                'hospitalData',
                'hospitalSummary',
                'month',
                'latestOpd'
            )
        ));
    }
}
