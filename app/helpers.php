<?php

use App\Models\Applicantdata;
use App\Models\Applicantfile;
use App\Models\Company;
use App\Models\Dashboarddata;
use App\Models\Department;
use App\Models\Harikhusus;
use App\Models\Jabatan;
use App\Models\Jobgrade;
use App\Models\Karyawan;
use App\Models\Liburnasional;
use App\Models\Lock;
use App\Models\Payroll;
use App\Models\Personnelrequestform;
use App\Models\Placement2;
use App\Models\Placement;
use App\Models\Requester;
use App\Models\Tambahan;
use App\Models\Ter;
use App\Models\Timeoff;
use App\Models\Timeoffrequester;
use App\Models\User;
use App\Models\Yfrekappresensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function nik($id)
{
    // Fetch the Karyawan data by ID
    $karyawan = Karyawan::where('id_karyawan', $id)->select('no_identitas')->first();

    if ($karyawan) {
        return (string) $karyawan->no_identitas;
    }
    return null;
}



function resetPasswordApi($email, $tanggalLahir)
{

    $response = Http::withToken('yifang18april2026')
        ->acceptJson()
        ->post('https://presensidb.yifang.co.id/api/reset-password', [
            // ->post('http://127.0.0.1:8000/api/reset-password', [
            'email' => $email,
            'tanggal_lahir' => $tanggalLahir,
        ]);

    if ($response->successful()) {
        return $response->json();
    }

    return [
        'success' => false,
        'message' => $response->json()['message'] ?? 'Request gagal'
    ];
}

function callUpdateUserDataApi($idUnikKaryawan, $companyName, $name, $outsource)
{
    try {
        $response = Http::withToken('yifang18april2026')
            ->timeout(10)
            ->retry(3, 200)
            ->post('https://presensidb.yifang.co.id/api/update-user-data', [
                'id_unik_karyawan' => $idUnikKaryawan,
                'company_name'     => $companyName,
                'name'     => $name,
                'outsource'     => $outsource,
            ]);

        // Kalau API gagal (422, 404, 500, dll)
        if ($response->failed()) {
            return [
                'success' => false,
                'message' => 'Gagal update data via API',
                'status'  => $response->status(),
                'response' => $response->json(),
            ];
        }

        // Sukses
        return [
            'success' => true,
            'message' => 'Berhasil update data via API',
            'data'    => $response->json(),
        ];
    } catch (\Throwable $e) {
        return [
            'success' => false,
            'message' => 'Terjadi error saat call API',
            'error'   => $e->getMessage(),
        ];
    }
}

function createUser($id_karyawan)
{
    $data = Karyawan::where('id_karyawan', $id_karyawan)->first();

    if (!$data) {
        return [
            'status' => false,
            'message' => 'Data karyawan tidak ditemukan'
        ];
    }

    // 🔐 password dari tanggal lahir
    $password = Carbon::parse($data->tanggal_lahir)->format('dmy');

    $response = Http::withToken('yifang18april2026')
        ->post('https://presensidb.yifang.co.id/api/create-user', [
            // ->post('http://127.0.0.1:8000/api/create-user', [
            'name' => $data->nama,                 // sesuaikan kolom
            'email' => $data->email,
            'password' => $password,
            'db_code' => 'sti',                // ✅ FIX sesuai request kamu
            'id_karyawan' => $data->id_karyawan,
            'id_unik_karyawan' => $data->id,
            'role' => 1,                           // default (ubah kalau perlu)
            'language' => 'Id',
            'outsource' => $data->outsource,       // ✅ ambil dari data
            'company_name' => nama_company($data->company_id) ?? null,
        ]);

    if ($response->successful()) {
        return [
            'status' => true,
            'message' => 'User berhasil dibuat',
            'data' => $response->json()
        ];
    }

    return [
        'status' => false,
        'message' => 'Gagal create user',
        'error' => $response->json()
    ];
}

function deleteUserByid_unik_karyawan($id_unik_karyawan)
{
    $response = Http::withToken('yifang18april2026')
        ->delete('https://presensidb.yifang.co.id/api/user/' . $id_unik_karyawan);
    // ->delete('http://127.0.0.1:8000/api/user/' . $id_karyawan);

    if ($response->successful()) {
        return [
            'status' => true,
            'message' => 'User berhasil dihapus di API',
            'data' => $response->json()
        ];
    }

    return [
        'status' => false,
        'message' => 'Gagal menghapus user',
        'error' => $response->json()
    ];
}

function updateEmail($oldEmail, $newEmail)
{
    $response = Http::withToken('yifang18april2026')
        ->post('https://presensidb.yifang.co.id/api/update-email', [
            'old_email' => $oldEmail,
            'new_email' => $newEmail,
        ]);

    if ($response->failed()) {
        return [
            'success' => false,
            'data' => $response->json()
        ];
    }

    return [
        'success' => true,
        'data' => $response->json()
    ];
}

function hitungTHR($id, $tgl, $gaji, $tanggal_akhir)
{
    $thr = 0;

    $lama_kerja = selisihBulanBulat($tgl, $tanggal_akhir);
    if ($lama_kerja < 12) {
        return $gaji / 12 * $lama_kerja;
    } else {
        return $gaji;
    }
}


function selisihBulanBulat($tgl, $tanggal_akhir)
{
    $nilai = selisihHari($tgl, $tanggal_akhir) / 365 * 12;
    // return round($nilai, 0, PHP_ROUND_HALF_UP);
    // return round($nilai + 1e-9, 0, PHP_ROUND_HALF_UP);
    return  round($nilai);
}
function selisihBulan($tgl, $tanggal_akhir)
{
    $nilai = selisihHari($tgl, $tanggal_akhir) / 365 * 12;
    return $nilai;
}
function selisihHari($tgl, $tanggal_akhir)
{
    return Carbon::parse($tgl)->diffInDays(Carbon::parse($tanggal_akhir));
}



function tgl_bergabung($id)
{
    $karyawan = Karyawan::where('id_karyawan', $id)
        ->select('tanggal_bergabung')
        ->first();

    if ($karyawan && !empty($karyawan->tanggal_bergabung)) {
        return \Carbon\Carbon::parse($karyawan->tanggal_bergabung)
            ->translatedFormat('d M Y');
    }

    return null;
}
function no_npwp($id)
{
    // Fetch the Karyawan data by ID
    $karyawan = Karyawan::where('id_karyawan', $id)->select('no_npwp')->first();

    if ($karyawan && $karyawan->no_npwp != "") {
        return "'" . $karyawan->no_npwp;
    }
    return null;
}

function tgl_lengkap($tgl)
{
    if (!$tgl) return null;
    return Carbon::parse($tgl)
        ->locale('id')
        ->translatedFormat('d M Y');
}

function getGrade($id)
{
    $data = Jobgrade::where('id', $id)->first();
    if ($data != null) return $data->grade;
    else return '';
}

// function selisihBulan($tgl, $tanggal_akhir)
// {
//     // return Carbon::parse($tgl)->diffInMonths(Carbon::now());
//     return Carbon::parse($tgl)->diffInMonths(Carbon::parse($tanggal_akhir));
// }
// function selisihHari($tgl, $tanggal_akhir)
// {
//     return Carbon::parse($tgl)->diffInDays(Carbon::parse($tanggal_akhir));
// }

// function hitungTHR($id, $tgl, $gaji, $tanggal_akhir)
// {

//     $thr = 0;
//     $selisih_hari = selisihHari($tgl, $tanggal_akhir);
//     if ($selisih_hari > 365) {
//         $thr = $gaji;
//     } else {
//         $karyawan = Karyawan::where('id_karyawan', $id)->first();
//         // $selisih_hari = Carbon::parse($tgl)->diffInDays(Carbon::parse($tanggal_akhir));
//         $thr =  $selisih_hari / 365 * $gaji;
//     }
//     return $thr;
// }

function saveDetail($user_id, $first_in, $first_out, $second_in, $second_out, $late, $shift, $date, $jabatan_id, $no_scan, $placement_id, $overtime_in, $overtime_out)
{
    $is_sunday = is_sunday($date);
    $is_libur_nasional = is_libur_nasional($date);
    $is_saturday = is_saturday($date, $shift);
    $is_friday = is_friday($date);

    $tambahan_shift_malam = 0;
    if ($no_scan === null) {
        $tgl = tgl_doang($date);
        $jam_kerja = hitung_jam_kerja($first_in, $first_out, $second_in, $second_out, $late, $shift, $date, $jabatan_id, get_placement($user_id));
        $terlambat = late_check_jam_kerja_only($first_in, $first_out, $second_in, $second_out, $shift, $date, $jabatan_id, get_placement($user_id));

        $langsungLembur = langsungLembur($second_out, $date, $shift, $jabatan_id, $placement_id);
        // if ($user_id == 11604) {
        //     dd($jam_kerja, $langsungLembur, $terlambat);
        // }

        $jam_lembur = hitungLembur($overtime_in, $overtime_out) / 60 + $langsungLembur;
        if ($shift == 'Malam') {
            if ($is_saturday) {
                if ($jam_kerja >= 6) {
                    // $jam_lembur = $jam_lembur + 1;
                    $tambahan_shift_malam = 1;
                }
            } else if ($is_sunday) {
                if ($jam_kerja >= 16) {
                    // $jam_lembur = $jam_lembur + 2;
                    $tambahan_shift_malam = 1;
                }
            } else {
                if ($jam_kerja >= 8) {
                    // $jam_lembur = $jam_lembur + 1;
                    $tambahan_shift_malam = 1;
                }
            }
        }

        // 22 driver
        if (($jam_lembur >= 9) && ($is_sunday == false) && ($jabatan_id != 22)) {
            $jam_lembur = 0;
        }
        // yig = 12, ysm = 13
        // if ($placement_id == 12 || $placement_id == 13 || $jabatan_id == 17) {
        if ($jabatan_id == 17 && $shift == 'Pagi') {
            if (is_jadwal_khusus_25_desember_2026($date)) {
                $jam_kerja = 6;
            } elseif ($is_friday) {
                $jam_kerja = 7.5;
            } elseif ($is_saturday) {
                $jam_kerja = 6;
            } else {
                $jam_kerja = 8;
            }
        }
        if ($jabatan_id == 17 && $is_sunday) {
            $jam_kerja = hitung_jam_kerja($first_in, $first_out, $second_in, $second_out, $late, $shift, $date, $jabatan_id, get_placement($user_id));
        }
        if ($jabatan_id == 17 && $is_friday && $shift == 'Malam') {
            if ($jam_kerja >= 8) {
                $jam_kerja = 8;
                $tambahan_shift_malam = 1;
            }
        }
        if (is_jadwal_khusus_25_desember_2026($date)) {
            $jam_kerja = min($jam_kerja, 6);
        }




        // 23 translator
        if ($jabatan_id == 23) {
            if ($is_sunday) {
                $jam_kerja /= 2;
                $jam_lembur /= 2;
            }
        }



        if ($terlambat > 0) $tambahan_shift_malam = 0;
        return [
            'tgl' => $tgl,
            'jam_kerja' => $jam_kerja,
            'terlambat' => $terlambat,
            'jam_lembur' => $jam_lembur,
            'tambahan_shift_malam' => $tambahan_shift_malam
        ];
    }
}

function files($ktp_count)
{
    if ($ktp_count == 0) return '';
    if ($ktp_count == 1) return 'file';
    if ($ktp_count > 1) return 'files';
}

function get_filename($filename)
{
    if ($filename == '') {
        return '';
    }
    $data_arr = explode('/', $filename);
    return ($data_arr[2]);
}

function underscore_filename($filename)
{
    $filename = preg_replace('/[^\x20-\x7E]/', '', $filename);

    // Ganti spasi dengan underscore agar lebih kompatibel
    $filename = str_replace(' ', '_', $filename);

    // Pastikan hanya karakter yang aman untuk nama file
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);

    return $filename;
}

function isDataUtamaLengkap()
{
    $data = Karyawan::whereIn('status_karyawan', ['PKWT', 'PKWTT', 'Dirumahkan'])
        ->where(function ($query) {
            $query->where('metode_penggajian', '')
                ->orWhere('company_id', 100)
                ->orWhere('placement_id', 100)
                ->orWhere('jabatan_id', 100);
        })
        ->count();
    return $data;
}

function getDataApi($apiUrl)
{
    try {
        // Make the GET request
        $response = Http::get($apiUrl);

        // Check if the request was successful
        if ($response->successful()) {
            // Get the response data
            $data = $response->json();

            // Return or process the data
            return $data;
        } else {
            // Handle request errors
            return [
                'status' => 'error',
                'message' => 'Failed to fetch data from the API',
                'error' => $response->body()
            ];
        }
    } catch (\Exception $e) {
        // Handle exceptions
        return [
            'status' => 'error',
            'message' => 'An error occurred',
            'error' => $e->getMessage()
        ];
    }
}

function check_resigned_blacklist($id)
{
    // Retrieve the applicant data
    $dataApplicant = Applicantdata::find($id);

    // Ensure that applicant data exists
    if (!$dataApplicant) {
        return 0;
    }

    // Search for a matching Karyawan record
    $karyawan = Karyawan::where('email', 'resigned_' . $dataApplicant->email)
        ->orWhere('email', 'blacklist_' . $dataApplicant->email)
        ->orWhere('email',  $dataApplicant->email)
        ->orWhere('no_identitas', trim($dataApplicant->no_identitas))
        ->orWhere('hp', trim($dataApplicant->hp))
        ->first();

    // If no matching Karyawan is found, return 0
    if (!$karyawan) {
        $data = [0, 0];
        return $data;
    }

    // Check the status of the Karyawan and return corresponding values
    switch ($karyawan->status_karyawan) {
        case 'Resigned':
            $data = [1, $karyawan->id_karyawan];
            return $data;
        case 'Blacklist':
            $data = [2, $karyawan->id_karyawan];
            return $data;
        default:
            $data = [3, $karyawan->id_karyawan];
            return $data;
    }
}


function get_ter($ptkp)
{

    switch ($ptkp) {
        case 'TK0':
            $ter = 'A';
            break;
        case 'TK1':
            $ter = 'A';
            break;
        case 'TK2':
            $ter = 'B';
            break;
        case 'TK3':
            $ter = 'B';
            break;
        case 'K0':
            $ter = 'A';
            break;
        case 'K1':
            $ter = 'B';
            break;
        case 'K2':
            $ter = 'B';
            break;
        case 'K3':
            $ter = 'C';
            break;
    }
    return $ter;
}

function clear_payroll_rebuild()
{
    $data = Lock::find(1);
    $data->rebuild_done = 0;
    $data->save();
}
function clear_build()
{
    $data = Lock::find(1);
    $data->build = 0;
    $data->save();
}

function delete_failed_jobs()
{
    DB::table('failed_jobs')->truncate();
}

function is_same_approver($requester_id)
{
    $data = Requester::where('request_id', $requester_id)->first();
    if ($data->approve_by_1 == $data->approve_by_2) return true;
    else return false;
}

function is_first_in_late($jam)
{
    $jam_max = '08:03';
    if ($jam > $jam_max)
        return true;
    else return false;
    // if (Carbon::parse($jam)->betweenIncluded('05:30', '10:00')) {
}

function isTimeoff($id_karyawan)
{
    if ($id_karyawan != null) {
        $data = Timeoffrequester::where('approve_by_1', $id_karyawan)->orWhere('approve_by_2', $id_karyawan)->first();
        if ($data) return true;
        else return false;
    }
}

function isRequester($id_karyawan)
{
    if ($id_karyawan != null) {
        $data = Requester::where('approve_by_1', $id_karyawan)->orWhere('approve_by_2', $id_karyawan)->orWhere('request_id', $id_karyawan)->first();

        if ($data) return true;
        else return false;
    }
}

function getDepartment($id_karyawan)
{
    if (
        $id_karyawan != null
    ) {
        $data = Karyawan::where('id_karyawan', $id_karyawan)->first();
        // dikasih if supaya 8000 yang gak terdaftar di karyawan bisa akses dan gak error
        if ($data) return $data->department_id;
        else return $id_karyawan;
    }
}
function getPLacement($id_karyawan)
{
    if (
        $id_karyawan != null
    ) {
        $data = Karyawan::where('id_karyawan', $id_karyawan)->first();
        // dikasih if supaya 8000 yang gak terdaftar di karyawan bisa akses dan gak error
        if ($data) return $data->placement_id;
        else return $id_karyawan;
    }
}

function isResigned($id)
{
    $data = Karyawan::where('id_karyawan', $id)->whereIn('status_karyawan', ['Resigned', 'Blacklist'])->first();
    if ($data == null) return false;
    else return true;
}

function get_first_name($name)
{
    if ($name != '') {
        $arrName = explode(' ', $name);
        return $arrName[0];
    }
}

function hitung_pph21_simple($total_bpjs_company, $ptkp, $gaji_bpjs)
{
    if ($gaji_bpjs != '' &&  $ptkp != '') {

        $ter = '';
        switch ($ptkp) {
            case 'TK0':
                $ter = 'A';
                break;
            case 'TK1':
                $ter = 'A';
                break;
            case 'TK2':
                $ter = 'B';
                break;
            case 'TK3':
                $ter = 'B';
                break;
            case 'K0':
                $ter = 'A';
                break;
            case 'K1':
                $ter = 'B';
                break;
            case 'K2':
                $ter = 'B';
                break;
            case 'K3':
                $ter = 'C';
                break;
        }

        $rate_pph21 = get_rate_ter_pph21($ptkp, $total_bpjs_company);
        $pph21 = ($total_bpjs_company * $rate_pph21) / 100;
    } else {
        $pph21 = 0;
    }
    return $pph21;
}

function hitung_pph21(
    $gaji_bpjs,
    $ptkp,
    $jht,
    $jp,
    $jkk,
    $jkm,
    $kesehatan,
    $total_gaji_lembur,
    $gaji_libur,
    $total_bonus_dari_karyawan,
    $tambahan_shift_malam,
    $company_id

) {
    if ($gaji_bpjs != '' &&  $ptkp != '') {

        if ($gaji_bpjs >= 12000000) $gaji_bpjs_kesehatan = 12000000;
        else $gaji_bpjs_kesehatan = $gaji_bpjs;

        if ($gaji_bpjs >= 10042300) $gaji_jp_max = 10042300;
        else $gaji_jp_max = $gaji_bpjs;

        // $gaji_bpjs_max = 0;
        // if ($gaji_bpjs >= 12000000) $gaji_bpjs_max = 12000000;
        // else $gaji_bpjs_max = $gaji_bpjs;

        if ($jht != 0) $jht_company = ($gaji_bpjs * 3.7) / 100;
        else $jht_company = 0;

        if ($jp != 0) $jp_company = ($gaji_jp_max * 2) / 100;
        else $jp_company = 0;

        if ($jkk) {
            $jkk_company = ($gaji_bpjs * 0.24) / 100;
            if ($company_id == 101) { // company STI = 101
                $jkk_company = ($gaji_bpjs * 0.89) / 100;
            }
        } else $jkk_company = 0;

        if ($jkm) $jkm_company = ($gaji_bpjs * 0.3) / 100;
        else $jkm_company = 0;

        if ($kesehatan != 0) $kesehatan_company = ($gaji_bpjs_kesehatan * 4) / 100;
        else $kesehatan_company = 0;


        $total_bpjs_company =
            // $gaji_bpjs + $jkk_company + $jkm_company + $kesehatan_company + $jp_company + $jht_company;
            // $gaji_bpjs + $jkk_company + $jkm_company + $kesehatan_company;
            $gaji_bpjs + $jkk_company + $jkm_company + $kesehatan_company +
            $total_gaji_lembur +
            $gaji_libur +
            $total_bonus_dari_karyawan +
            $tambahan_shift_malam;

        $ter = '';
        switch ($ptkp) {
            case 'TK0':
                $ter = 'A';
                break;
            case 'TK1':
                $ter = 'A';
                break;
            case 'TK2':
                $ter = 'B';
                break;
            case 'TK3':
                $ter = 'B';
                break;
            case 'K0':
                $ter = 'A';
                break;
            case 'K1':
                $ter = 'B';
                break;
            case 'K2':
                $ter = 'B';
                break;
            case 'K3':
                $ter = 'C';
                break;
        }

        $rate_pph21 = get_rate_ter_pph21($ptkp, $total_bpjs_company);
        $pph21 = ($total_bpjs_company * $rate_pph21) / 100;
    } else {
        $pph21 = 0;
    }
    return $pph21;
}

function is_perbulan()
{
    $is_perbulan = false;
    $data_karyawan = Karyawan::where('id_karyawan', auth()->user()->username)->where('metode_penggajian', 'Perbulan')->first();
    if ($data_karyawan != null) $is_perbulan = true;
    else $is_perbulan = false;
    return $is_perbulan;
}

function check_fail_job()
{
    $fail = DB::table('failed_jobs')->count();
    if ($fail > 0) return true;
    else return false;
}

function check_rebuild_done()
{
    $lock = Lock::find(1);
    if ($lock->rebuild_done == 1) return true;
    else return false;
}
function check_rebuilding()
{
    $lock = Lock::find(1);
    if ($lock->rebuild_done == 2) return true;
    else return false;
}

function check_for_new_approved_request()
{
    return Personnelrequestform::where('status', 'Approved')->count();
}
function check_for_new_applyingrequest()
{
    return Personnelrequestform::where('status', 'Applying')->count();
}
function check_for_new_Timeoff_request()
{
    return Timeoff::where('status', 'Confirmed')->count();
}
function check_for_menunggu_approval_Timeoff_request()
{
    return Timeoff::where('status', 'Menunggu Approval')->count();
}


function changeToAdmin($id)
{
    $check_user = Requester::where('request_id', $id)
        ->where('request_id', $id)
        ->orWhere('approve_by_1', $id)
        ->orWhere('approve_by_2', $id)->first();

    $check_user_time_off = Timeoffrequester::where('approve_by_1', $id)
        ->orWhere('approve_by_2', $id)->first();

    // dd($check_user == null);
    if ($check_user == null && $check_user_time_off == null) {
        $data = User::where('username', $id)->first();
        $data->role = 1;
        $data->save();
    }
}

function changeToRequest($id)
{

    if ($id != '') {
        $data = User::where('username', $id)->first();
        $data->role = 2;
        $data->save();
    }
}

function clear_dot($filename, $fileExtension)
{
    $lastDotPosition = strrpos($filename, '.');

    // Split the filename into two parts: before the last dot and after
    $beforeLastDot = substr($filename, 0, $lastDotPosition);
    $afterLastDot = substr($filename, $lastDotPosition);

    $data_arr = explode('.', $afterLastDot);
    $length = count($data_arr); // Count the elements in the array
    if ($length == 2)
        switch ($data_arr[1]) {
            case 'pdf':
                break;
            case 'jpg':
                break;
            case 'jpeg':
                break;
            case 'png':
                break;
            default:
                $afterLastDot = $data_arr[1] . '.' . $fileExtension;
                break;
        }

    // Replace all dots with underscores in the part before the last dot
    $beforeLastDot = str_replace('.', ' ', $beforeLastDot);

    // Concatenate the modified part with the unmodified last dot part
    if ($lastDotPosition) {
        $newFilename = $beforeLastDot . $afterLastDot;
    } else {

        $data_arr = explode('.', $filename);
        $length = count($data_arr); // Count the elements in the array
        if ($length == 1)
            $newFilename = $filename . '.' . $fileExtension;
    }



    return $newFilename;
}

function getName($id)
{
    $data = Karyawan::where('id_karyawan', $id)->first();
    if ($data != null)
        return  $data->nama;
    else return '';
}

function getId($id)
{
    $data = Karyawan::find($id);
    if ($data) {
    }
    if ($data != null)
        return  $data->id_karyawan;
    else return '';
}

function check_id_file_karyawan($id_file_karyawan)
{
    $data = Karyawan::where('id_file_karyawan', $id_file_karyawan)->first();
    if ($data != null) return $id_file_karyawan;
    else return 'false';
}

function check_di_user($email)
{
    $data = User::where('email', trim($email, ' '))->first();
    if ($data != null) return $data->username;
    else return '';
}
function check_di_karyawan($email)
{
    $data = Karyawan::where('email', trim($email, ' '))->first();
    if ($data != null) return $data->id_karyawan;
    else return false;
}

function nama_department($id): string
{
    return empty($id)
        ? '-'
        : Department::whereKey($id)->value('nama_department') ?? '-';
}
function nama_company($id): string
{
    return empty($id)
        ? '-'
        : Company::whereKey($id)->value('company_name') ?? '-';
}
function nama_placement($id): string
{
    if (empty($id)) {
        return '-';
    }

    return Placement::whereKey($id)->value('placement_name') ?? '-';
}
function nama_placement2($id): string
{
    return empty($id)
        ? '-'
        : Placement2::whereKey($id)->value('nama_placement') ?? '-';
}


function nama_jabatan($id): string
{
    return empty($id)
        ? '-'
        : Jabatan::whereKey($id)->value('nama_jabatan') ?? '-';
}

function get_rate_ter_pph21($ptkp, $total_bpjs_company)
{

    if ($ptkp != '' && $total_bpjs_company != 0) {
        switch ($ptkp) {
            case 'TK0':
                $ter = 'A';
                break;
            case 'TK1':
                $ter = 'A';
                break;
            case 'TK2':
                $ter = 'B';
                break;
            case 'TK3':
                $ter = 'B';
                break;
            case 'K0':
                $ter = 'A';
                break;
            case 'K1':
                $ter = 'B';
                break;
            case 'K2':
                $ter = 'B';
                break;
            case 'K3':
                $ter = 'C';
                break;
        }
        $data_ter = Ter::where('ter', $ter)->where('to', '>=', $total_bpjs_company)->orderBy('to', 'asc')->first();
        return $data_ter->rate;
    }
}

function nama_bulan($bulan)
{
    switch ($bulan) {
        case 1:
            $monthNama = 'Januari';
            break;
        case 2:
            $monthNama = 'Februari';
            break;
        case 3:
            $monthNama = 'Maret';
            break;
        case 4:
            $monthNama = 'April';
            break;
        case 5:
            $monthNama = 'Mei';
            break;
        case 6:
            $monthNama = 'Juni';
            break;
        case 7:
            $monthNama = 'Juli';
            break;
        case 8:
            $monthNama = 'Agustus';
            break;
        case 9:
            $monthNama = 'September';
            break;
        case 10:
            $monthNama = 'Oktober';
            break;
        case 11:
            $monthNama = 'November';
            break;
        case 12:
            $monthNama = 'Desember';
            break;
    }
    return $monthNama;
}

function getCauserName($id)
{
    if ($id != null) {
        $data = User::find($id);
        if ($data == null) return $id;
        else return $data->name;
    }
}

function getSubjectName($id)
{
    if ($id != null) {
        $data = Karyawan::find($id);
        if ($data == null) return $id;
        else return $data->nama;
    }
}


function check_storage($id_karyawan)
{
    $data = Applicantfile::where('id_karyawan', $id_karyawan)->first();
    if ($data == null) return false;
    else return true;
}

function buat_tanggal($month, $year)
{
    if ($month < 10) $month = '0' . $month;
    return $year . '-' . $month . '-01';
}

function check_resigned_validity($month, $year, $tgl_resigned)

{
    // Convert the resignation date to a timestamp
    $resigned_timestamp = strtotime($tgl_resigned);

    // Get the start and end timestamps for the specified month and year
    $start_date = strtotime("$year-$month-01");
    $end_date = strtotime("$year-$month-01 +1 month");

    $valid = $resigned_timestamp >= $start_date && $resigned_timestamp <= $end_date;
    return $valid;
}

function selisih_hari($date1, $date2)
{
    $date1_obj = Carbon::createFromFormat('Y-m-d', $date1);
    $date2_obj = Carbon::createFromFormat('Y-m-d', $date2);
    $difference = $date2_obj->diffInDays($date1_obj);
    return $difference;
}

function dateTimeFormat($tgl)
{
    return date('d-M-Y, H:i:s', strtotime($tgl));
}

function convertTgl($tanggal)
{
    return date('Y-m-d', strtotime($tanggal));
}

function getStatusColor($kode_status)
{

    $status_color = '';
    switch ($kode_status) {
        case 1:
            $status_color = 'text-bg-primary';
            break;
        case 2:
            $status_color = 'text-bg-secondary';
            break;
        case 3:
            $status_color = 'text-warning';
            break;
        case 4:
            $status_color = 'text-bg-danger';
            break;
        case 5:
            $status_color = 'text-bg-dark';
            break;
        case 6:
            $status_color = 'text-bg-warning';
            break;
        case 7:
            $status_color = 'text-bg-info';
            break;
        case 8:
            $status_color = 'text-bg-success';
            break;
    }
    return $status_color;
}
function getNamaStatus($kode_status)
{

    $nama_status = '';
    switch ($kode_status) {
        case 1:
            $nama_status = 'Melamar';
            break;
        case 2:
            $nama_status = 'Sedang Komunikasi';
            break;
        case 3:
            $nama_status = 'Psikotest';
            break;
        case 4:
            $nama_status = 'Interview';
            break;
        case 5:
            $nama_status = 'Ditolak';
            break;
        case 6:
            $nama_status = 'Cadangan';
            break;
        case 7:
            $nama_status = 'Onboarding';
            break;
        case 8:
            $nama_status = 'Diterima';
            break;
    }
    return $nama_status;
}


function getFilenameExtension($filename)
{
    try {
        $arrNamas = explode('.', $filename);
        return $arrNamas[1];
    } catch (\Exception $e) {
        // dd($filename->getClientOriginalExtension());
        return $e->getMessage();
    }
}

function getFilename($filename)
{
    $arrNamas = explode('/', $filename);
    return $arrNamas[2];
}

function getUrl($filename)
{
    if ($filename) {
        $url = Storage::url($filename);
        return $url;
    }
}

function showImage($id)
{
    $data = Applicantfile::findOrFail($id);
    if ($data != null) {


        $fileId = $data->filename;

        // $assetPath = Storage::disk('google')->url($fileId);
        $url = Storage::url($fileId);

        // $url = Storage::disk('google')->temporaryUrl(
        //     $fileId,
        //     now()->addMinutes(5)
        // );
        // $files = Storage::disk('google')->files();
        // dd($files);

        return $url;
    }
}

function makeApplicationId($nama, $date)
{
    if ($nama != '' && $date != '') {

        $nama = trim($nama);
        $arrNamas = explode(' ', $nama);
        $arrDates = explode('-', $date);
        $nama_sambung = '';
        $date_sambung = '';
        foreach ($arrNamas as $arrNama) {
            $nama_sambung .= $arrNama . '_';
        }
        $nama_sambung = rtrim($nama_sambung, '_');

        foreach ($arrDates as $arrDate) {
            $date_sambung .= $arrDate . '_';
        }
        $date_sambung = rtrim($date_sambung, '_');

        return $nama_sambung . '_' . $date_sambung;
    }
}

function bedaMenit($startTime, $endTime)
{
    $startTime = Carbon::createFromFormat('H:i:s', $startTime);
    $endTime = Carbon::createFromFormat('H:i:s', $endTime);
    $diffInMinutes = $endTime->diffInMinutes($startTime);
    return $diffInMinutes;
}

function sambungKata($words)
{
    $arrDepts = explode(' ', $words);
    $department = '';
    foreach ($arrDepts as $arrDept) {
        $department .= $arrDept . '_';
    }
    $department = rtrim($department, '_');
    return $department;
}

function shortJam($jam)
{
    if ($jam != null) {
        $arrJam = explode(':', $jam);
        return $arrJam[0] . ':' . $arrJam[1];
    }
}

// function manfaat_libur($month, $year, $libur, $user_id, $tgl_bergabung)
// {
//     $data = Yfrekappresensi::where('user_id', $user_id)->whereMonth('date', $month)->whereYear('date', $year)->orderBy('date', 'asc')->first();
//     $tgl_mulai_kerja = Carbon::parse($data->date)->day;
//     dd($tgl_mulai_kerja);
//     $manfaat_libur = 0;
//     foreach ($libur as $l) {
//         $tgl_libur = Carbon::parse($l->tanggal_mulai_hari_libur)->day;
//         if ($tgl_libur == 1)  $manfaat_libur++;
//         if (
//             $tgl_mulai_kerja < $tgl_libur || $tgl_bergabung
//             < $tgl_libur
//         ) $manfaat_libur++;
//     }


//     return $manfaat_libur;
// }

function manfaat_libur2($month, $year, $libur, $user_id, $tgl_bergabung)
{
    $data_awal = Yfrekappresensi::where('user_id', $user_id)
        ->whereMonth('date', $month)
        ->whereYear('date', $year)
        ->orderBy('date', 'asc')
        ->first();
    $data_akhir = Yfrekappresensi::where('user_id', $user_id)
        ->whereMonth('date', $month)
        ->whereYear('date', $year)
        ->orderBy('date', 'desc')
        ->first();

    // Check if $data is null
    if (!$data_awal) {
        return 0; // No data found, so no benefit from holidays
    }

    $tgl_mulai_kerja = $data_awal->date;
    $tgl_akhir_kerja = $data_akhir->date;


    $manfaat_libur = 0;
    // dd($libur->count());
    $is_tgl_1 = false;
    foreach ($libur as $l) {
        $tgl_libur = $l->tanggal_mulai_hari_libur;

        // Check if the holiday falls on the first day of the month
        $tgl_libur_obj = Carbon::parse($tgl_libur);

        if ($tgl_mulai_kerja <= $tgl_libur && $tgl_akhir_kerja >= $tgl_libur) {
            $manfaat_libur++;
        }

        if ($tgl_libur_obj->day == 1) {
            $is_tgl_1 = true;
        }


        // Check if the holiday falls after the start date of work or joining date
    }
    $is_karyawan_lama = false;
    // $beginning_date = new DateTime("$year-$month-01");

    $beginning_date = buat_tanggal($month, $year);
    $is_karyawan_lama = $tgl_bergabung < $beginning_date;

    if (($is_tgl_1 && $manfaat_libur != 0 && $is_karyawan_lama) || ($is_tgl_1 && $manfaat_libur == 0 && $is_karyawan_lama)) {
        $manfaat_libur++;
    }



    // if ($user_id == 7415) {
    //     dd($manfaat_libur, $is_karyawan_lama);
    // }

    // if ($user_id == '7503') dd($is_karyawan_lama, $manfaat_libur);

    // $beginning_date = new DateTime("$year-$month-01");
    // if (($libur->count() == 1) && ($tgl_libur_obj->day == 1) && ($tgl_bergabung < $beginning_date)) {
    //     $manfaat_libur = 0;
    //     dd('hanya 1 tanggal libur dan tanggal 1');
    // } else {
    //     dd('hanya 1 tanggal libur dan tanggal 1');
    //     $manfaat_libur++;
    // }


    //   && $tgl_bergabung < $tgl_libur

    return $manfaat_libur;
}

function manfaat_libur($month, $year, $libur, $user_id, $tgl_bergabung)
{
    $data_awal = Yfrekappresensi::where('user_id', $user_id)
        ->whereMonth('date', $month)
        ->whereYear('date', $year)
        ->orderBy('date', 'asc')
        ->first();
    $data_akhir = Yfrekappresensi::where('user_id', $user_id)
        ->whereMonth('date', $month)
        ->whereYear('date', $year)
        ->orderBy('date', 'desc')
        ->first();

    // Check if $data is null
    if (!$data_awal) {
        return 0; // No data found, so no benefit from holidays
    }

    $tgl_mulai_kerja = $data_awal->date;
    $tgl_akhir_kerja = $data_akhir->date;

    $is_karyawan_lama = false;

    $beginning_date = buat_tanggal($month, $year);

    $is_karyawan_lama = new DateTime($tgl_bergabung) <= new DateTime($beginning_date);



    // if ($user_id == 8227 && $is_karyawan_lama) return $libur->count();

    // lll
    // dd(new DateTime($tgl_bergabung), new DateTime($beginning_date));
    // if ($user_id == 8230) dd($user_id, $is_karyawan_lama, $tgl_bergabung, $beginning_date);
    if ($is_karyawan_lama) {
        return $libur->count();
    }


    $manfaat_libur = 0;
    // dd($libur->count());
    $is_tgl_1 = false;
    foreach ($libur as $l) {
        $tgl_libur = $l->tanggal_mulai_hari_libur;

        // Check if the holiday falls on the first day of the month
        $tgl_libur_obj = Carbon::parse($tgl_libur);

        // if ($user_id == 8230) dd($user_id, $is_karyawan_lama, $tgl_bergabung, $beginning_date, $manfaat_libur, $tgl_mulai_kerja, $tgl_akhir_kerja, $tgl_libur);
        // if ($user_id == 8230) dd($tgl_akhir_kerja >= $tgl_libur);
        // if ($tgl_mulai_kerja <= $tgl_libur && $tgl_akhir_kerja >= $tgl_libur) {
        if ($tgl_mulai_kerja <= $tgl_libur) {
            $manfaat_libur++;
        }

        if ($tgl_libur_obj->day == 1) {
            $is_tgl_1 = true;
        }


        // Check if the holiday falls after the start date of work or joining date
    }
    // if ($user_id == 1076) dd($manfaat_libur, $is_tgl_1);



    // if ($is_karyawan_lama) {

    //     if (($is_tgl_1 && $manfaat_libur != 0) || ($is_tgl_1 && $manfaat_libur == 0)) {
    //         $manfaat_libur++;
    //     }
    // }

    // if (($is_tgl_1 && $manfaat_libur != 0 && $is_karyawan_lama) || ($is_tgl_1 && $manfaat_libur == 0 && $is_karyawan_lama)) {
    //     $manfaat_libur++;
    // }



    return $manfaat_libur;
}

function manfaat_libur_resigned($month, $year, $libur, $user_id, $tanggal_resigned)
{

    // $data = Karyawan::where('id_karyawan', $user_id)
    //     ->where('metode_penggajian', 'Perbulan')
    //     ->whereMonth('tanggal_resigned', $month)
    //     ->whereYear('tanggal_resigned', $year)
    //     ->first();
    $manfaat_libur_resigned = 0;

    $tgl_resigned = Carbon::parse($tanggal_resigned);
    foreach ($libur as $l) {
        $tgl_libur = $l->tanggal_mulai_hari_libur;
        // Check if the holiday falls on the first day of the month
        $tgl_libur_obj = Carbon::parse($tgl_libur);
        // $tgl_libur = Carbon::parse($l->tanggal_mulai_hari_libur)->day;
        if ($tgl_libur == 1 && $tanggal_resigned < $tgl_libur) $manfaat_libur_resigned++;

        if ($tgl_resigned > $tgl_libur) $manfaat_libur_resigned++;
    }
    // dd($user_id, $manfaat_libur_resigned);
    // if ($user_id == '1145') dd($user_id, $manfaat_libur_resigned);
    return $manfaat_libur_resigned;
}

function delete_all_presensi_kosong()
{

    Yfrekappresensi::whereNull('first_in')
        ->whereNull('first_out')
        ->whereNull('second_in')
        ->whereNull('second_out')
        ->whereNull('overtime_in')
        ->whereNull('overtime_out')
        ->delete();
}

function check_absensi_kosong()
{
    $absensiKosong =
        $data = Yfrekappresensi::where('first_in', null)
        ->where('first_out', null)
        ->where('second_in', null)
        ->where('second_out', null)
        ->where('overtime_in', null)
        ->where('overtime_out', null)
        ->count();
    return $absensiKosong;
}

function check_id_presensi()
{
    $karyawanHadir = DB::table('yfpresensis')
        ->select('user_id', 'date')
        ->distinct()
        ->get();

    $no_id = [];
    foreach ($karyawanHadir as $k) {
        $data = User::where('username', trim($k->user_id))->first();

        if ($data == null) {
            $no_id[] = $k->user_id; // Use [] to append to the array instead of overwriting it
        }
    }

    return $no_id;
}

function get_placement($id)
{
    $data = Karyawan::where('id_karyawan', $id)->first();
    if ($data == null) {
        dd('ID tidak diketemukan : ' . $id);
    } else {

        return $data->placement_id;
    }
}
function getTotalWorkingDays($year, $month)
{
    $totalDays = Carbon::createFromDate($year, $month, 1)->daysInMonth;
    $workingDays = 0;

    for ($day = 1; $day <= $totalDays; $day++) {
        $date = Carbon::createFromDate($year, $month, $day);
        // Check if it's not Sunday (0 represents Sunday)
        if ($date->dayOfWeek != Carbon::SUNDAY) {
            $workingDays++;
        }
    }
    return $workingDays;
}

function is_puasa($tgl)
{
    // Start date dan end date = tanggal mulai dan akhir puasa
    $start_date = '2026-02-19';
    $end_date = '2026-03-19';
    // Jika ada tanggal spesial lainnya, tambahkan di array $special_dates
    $special_dates = ['2024-04-20', '2024-04-27'];
    if ($tgl >= $start_date && $tgl <= $end_date) return true;
    // else if (in_array($tgl, $special_dates)) return true;
    return false;
}



function is_libur_nasional($tanggal)
{
    if ($tanggal === '2025-04-18') {
        return false;
    }

    $data = Liburnasional::where('tanggal_mulai_hari_libur', $tanggal)->first();
    if ($data != null) return true;
    return false;
}

function is_halfday($first_in, $first_out, $second_in, $second_out)
{
    if ($first_in != null  && $first_out != null && $second_in == null && $second_out == null) {
        return 1;
    } else if ($first_in == null  && $first_out == null && $second_in != null && $second_out != null) {
        return 2;
    } else {
        return 0;
    }
}

function jumlah_libur_nasional($month, $year)
{
    $jumlah_libur =  Liburnasional::whereMonth('tanggal_mulai_hari_libur', $month)
        ->whereYear('tanggal_mulai_hari_libur', $year)
        ->sum('jumlah_hari_libur');
    return $jumlah_libur;
}

function countWorkingDays($month, $year, $ignore)
{
    // $ignore = 0-6 = sunday - saturday, ex. countDays(2024, 1, array(0,6))-> exclude saturday and sunday
    $count = 0;
    $counter = mktime(0, 0, 0, $month, 1, $year);
    while (date("n", $counter) == $month) {
        if (in_array(date("w", $counter), $ignore) == false) {
            $count++;
        }
        $counter = strtotime("+1 day", $counter);
    }
    return $count;
}


function acakPassword($nama)
{
    $arrNama = explode(' ', $nama);
    return Hash::make($arrNama[0] . '_out_' . $arrNama[0]);
}
function acakEmail($nama, $id)
{
    $arrNama = explode(' ', $nama);

    return $arrNama[0]  . '_' . $arrNama[0] . '_' . $id . '@' . $arrNama[0] . '.'
        .     'out';
}
function is_data_locked()
{
    $data = Lock::find(1);
    if ($data->data == 1) {
        return true;
    } else {
        return false;
    }
}

function adjustSalary()
{
    $ninetyDaysAgo = Carbon::now()->subDays(90);
    $hundredTwentyDaysAgo = Carbon::now()->subDays(120);
    $hundredFiftyDaysAgo = Carbon::now()->subDays(150);
    $hundredEigtyDaysAgo = Carbon::now()->subDays(180);
    $twoHundredTenDaysAgo = Carbon::now()->subDays(210);
    $twoHundredFortyDaysAgo = Carbon::now()->subDays(240);

    // 90 <= 119
    $data = Karyawan::where('tanggal_bergabung', '<=', $ninetyDaysAgo)->where('tanggal_bergabung', '>', $hundredTwentyDaysAgo)
        ->where('gaji_pokok', '<', 2100000)
        ->whereNot('gaji_pokok', 0)
        ->whereIn('status_karyawan', ['PKWT', 'PKWTT', 'Dirumahkan'])
        ->whereNotIn('department_id', [3, 5])
        ->orderBy('tanggal_bergabung', 'desc')
        ->get();
    $gaji_rekomendasi = 2100000;
    if ($data != null) {
        foreach ($data as $d) {
            $d = Karyawan::find($d->id);
            $d->gaji_pokok = $gaji_rekomendasi;
            $d->save();
        }
    }



    // 120 < 149
    $data = Karyawan::where('tanggal_bergabung', '<=', $hundredTwentyDaysAgo)->where('tanggal_bergabung', '>', $hundredFiftyDaysAgo)
        ->where('gaji_pokok', '<', 2200000)
        ->whereNot('gaji_pokok', 0)
        ->whereIn('status_karyawan', ['PKWT', 'PKWTT', 'Dirumahkan'])
        ->whereNotIn('department_id', [3, 5])
        ->orderBy('tanggal_bergabung', 'desc')
        ->get();
    $gaji_rekomendasi = 2200000;
    if ($data != null) {
        foreach ($data as $d) {
            $d = Karyawan::find($d->id);
            $d->gaji_pokok = $gaji_rekomendasi;
            $d->save();
        }
    }


    // 150 < 179
    $data = Karyawan::where('tanggal_bergabung', '<=', $hundredFiftyDaysAgo)->where('tanggal_bergabung', '>', $hundredEigtyDaysAgo)
        ->where('gaji_pokok', '<', 2300000)
        ->whereNot('gaji_pokok', 0)
        ->whereIn('status_karyawan', ['PKWT', 'PKWTT', 'Dirumahkan'])
        ->whereNotIn('department_id', [3, 5])
        ->orderBy('tanggal_bergabung', 'desc')
        ->get();
    $gaji_rekomendasi = 2300000;
    if ($data != null) {
        foreach ($data as $d) {
            $d = Karyawan::find($d->id);
            $d->gaji_pokok = $gaji_rekomendasi;
            $d->save();
        }
    }

    // 180 < 209
    $data = Karyawan::where('tanggal_bergabung', '<=', $hundredEigtyDaysAgo)->where('tanggal_bergabung', '>', $twoHundredTenDaysAgo)
        ->where('gaji_pokok', '<', 2400000)
        ->whereNot('gaji_pokok', 0)
        ->whereIn('status_karyawan', ['PKWT', 'PKWTT', 'Dirumahkan'])
        ->whereNotIn('department_id', [3, 5])
        ->orderBy('tanggal_bergabung', 'desc')
        ->get();
    $gaji_rekomendasi = 2400000;
    if ($data != null) {
        foreach ($data as $d) {
            $d = Karyawan::find($d->id);
            $d->gaji_pokok = $gaji_rekomendasi;
            $d->save();
        }
    }

    // 210 < 240
    $data = Karyawan::where('tanggal_bergabung', '<=', $twoHundredTenDaysAgo)
        // ->where('tanggal_bergabung', '>', $twoHundredFortyDaysAgo)
        ->where('gaji_pokok', '<', 2500000)
        ->whereNot('gaji_pokok', 0)
        ->whereIn('status_karyawan', ['PKWT', 'PKWTT', 'Dirumahkan'])
        ->whereNotIn('department_id', [3, 5])
        ->orderBy('tanggal_bergabung', 'desc')
        ->get();
    $gaji_rekomendasi = 2500000;
    if ($data != null) {
        foreach ($data as $d) {
            $d = Karyawan::find($d->id);
            $d->gaji_pokok = $gaji_rekomendasi;
            $d->save();
        }
    }
}

function role_name($role)
{
    switch ($role) {
        case 0:
            $roleName = "Board of Director";
            break;
        case 1:
            $roleName = "User";
            break;
        case 2:
            $roleName = "Request";
            break;
        case 4:
            $roleName = "Junior Admin";
            break;
        case 5:
            $roleName = "Admin";
            break;
        case 6:
            $roleName = "Senior Admin";
            break;
        case 7:
            $roleName = "Super Admin";
            break;
    }
    return $roleName;
}

function ratarata($ndays)
{
    $events = 0;
    $avg = 0;
    $i = 0;
    $cx = 0;
    while ($cx < $ndays) {
        $today = Carbon::today();
        $events = Yfrekappresensi::whereDate('date',  $today->subDays($i + 1))->count();
        if ($events != 0) {
            $avg += $events;
            $data[] = $events;
            $cx++;
        }
        $i++;
    }
    return round($avg / $ndays);
}

function is_40_days($month, $year)
{
    $tgl = $year . '-' . $month . '-01';

    $fortyDaysAgo = Carbon::now()->subDays(40);
    $yourDate = Carbon::parse($tgl);
    if ($yourDate->lessThan($fortyDaysAgo)) {
        // Date is more than 35 days ago
        // Your logic here
        // echo 'Date is more than 35 days ago.';
        return true;
    } else {
        // Date is 35 days ago or less
        // Your logic here
        // echo 'Date is 35 days ago or less.';
        return false;
    }
}

function lama_bekerja($tgl_mulai_kerja, $tgl_resigned)
{
    $tgl_mulai_kerja = Carbon::parse($tgl_mulai_kerja);
    $tgl_resigned = Carbon::parse($tgl_resigned);
    $days = $tgl_resigned->diffinDays($tgl_mulai_kerja);
    return $days;
}

function JumlahHariCuti($user_id, $tanggal_resigned, $month, $year)
{
    $dataResignedArr = [];
    $cutiArr = [];
    $data = Karyawan::where('id_karyawan', $user_id)
        ->where('tanggal_resigned', '!=', null)
        ->whereMonth('tanggal_resigned', $month)
        ->whereYear('tanggal_resigned', $year)
        ->first();

    $haricuti = Liburnasional::whereMonth('tanggal_mulai_hari_libur', $month)
        ->whereYear('tanggal_mulai_hari_libur', $year)
        ->orderBy('tanggal_mulai_hari_libur', 'asc')
        ->get();

    foreach ($haricuti as $h) {
        if ($h->jumlah_hari_libur == 1) {
            $cutiArr[] = [
                'tgl' => $h->tanggal_mulai_hari_libur,
            ];
        } else {
            $i = 0;
            for ($i = 0; $i < $h->jumlah_hari_libur; $i++) {
                $cutiArr[] = [
                    'tgl' => Carbon::parse($h->tanggal_mulai_hari_libur)
                        ->addDay($i)
                        ->format('Y-m-d'),
                ];
            }
        }
    }

    // foreach ($data as $d) {
    $startDate = Carbon::parse($data->tanggal_bergabung);
    $endDate = Carbon::parse($tanggal_resigned);
    $days = $endDate->diffinDays($startDate);
    $cuti = 0;

    foreach ($cutiArr as $c) {
        $resigned = Carbon::createFromFormat('Y-m-d', $tanggal_resigned);
        $libur = Carbon::createFromFormat('Y-m-d', $c['tgl']);
        if ($resigned->gt($libur)) {
            $cuti++;
        }
    }

    return $cuti;
}

function jumlah_hari_resign($tanggal_bergabung, $tanggal_resigned)
{
    $bergabung = Carbon::parse($tanggal_bergabung);
    $resigned = Carbon::parse($tanggal_resigned);
    if ($tanggal_resigned == null) {
        return null;
    } else {
        return $resigned->diffInDays($tanggal_bergabung);
    }
}

function lama_resign($tanggal_bergabung, $tanggal_resigned, $tanggal_blacklist)
{
    // dd($tanggal_bergabung, $tanggal_resigned, $tanggal_blacklist);
    $bergabung = Carbon::parse($tanggal_bergabung);
    $resigned = Carbon::parse($tanggal_resigned);
    $blacklist = Carbon::parse($tanggal_blacklist);

    if ($tanggal_resigned == null && $tanggal_blacklist != null) {
        return $blacklist->diffInDays($tanggal_bergabung);
    } elseif ($tanggal_resigned != null && $tanggal_blacklist == null) {
        return $resigned->diffInDays($tanggal_bergabung);
    } else {
        return null;
    }
}

function convert_numeric($number)
{
    $number = trim($number, "Rp\u{A0}"); // Hapus "Rp" dan spasi khusus
    $number = str_replace(',', '.', $number); // Ganti koma (,) dengan titik (.)

    $arrNumber = explode('.', $number); // Pisahkan berdasarkan titik (.)
    $numberString = '';

    for ($i = 0; $i < count($arrNumber); $i++) {
        $numberString .= $arrNumber[$i]; // Gabungkan kembali tanpa pemisah
    }

    return (int) $numberString; // Konversi ke integer
}

function convert_numeric_yang_pertama($number)
{
    $number = trim($number, "Rp\u{A0}");
    $arrNumber = explode('.', $number);
    $numberString = '';
    for ($i = 0; $i < count($arrNumber); $i++) {
        $numberString = $numberString . $arrNumber[$i];
    }
    return (int) $numberString;
}

function month_year($tgl)
{
    $date = Carbon::createFromFormat('Y-m-d', $tgl);
    $monthName = $date->format('F');
    $year = $date->format('Y');
    return $monthName . ' ' . $year;
}

function check_bulan($tgl, $bulan, $tahun)
{
    $arrTgl = explode('-', $tgl);
    if ($arrTgl[0] == $tahun && $arrTgl[1] == $bulan) {
        return true;
    } else {
        return false;
    }
}

function nama_file_excel($nama_file, $month, $year)
{
    $arrNamaFile = explode('.', $nama_file);
    return $arrNamaFile[0] . '_' . monthName($month) . '_' . $year . '.' . $arrNamaFile[1];
}

function ada_tambahan($id)
{
    $data = Tambahan::where('user_id', $id)->first();
    if ($data == null) {
        return false;
    } else {
        return true;
    }
}

function monthName($tgl)
{
    if ($tgl < 1 || $tgl > 12) {
        $tgl = now()->month;
    }
    switch ($tgl) {
        case 1:
            $monthNama = 'Januari';
            break;
        case 2:
            $monthNama = 'Februari';
            break;
        case 3:
            $monthNama = 'Maret';
            break;
        case 4:
            $monthNama = 'April';
            break;
        case 5:
            $monthNama = 'Mei';
            break;
        case 6:
            $monthNama = 'Juni';
            break;
        case 7:
            $monthNama = 'Juli';
            break;
        case 8:
            $monthNama = 'Agustus';
            break;
        case 9:
            $monthNama = 'September';
            break;
        case 10:
            $monthNama = 'Oktober';
            break;
        case 11:
            $monthNama = 'November';
            break;
        case 12:
            $monthNama = 'Desember';
            break;
    }
    return $monthNama;
}

function absen_kosong($first_in, $first_out, $second_in, $second_out, $overtime_in, $overtime_out)
{
    if ($first_in == '' && $first_out == '' && $second_in == '' && $second_out == '' && $overtime_in == '' && $overtime_out == '') {
        // if($first_in == null && $first_out ==  null && $second_in ==  null && $second_out ==  null && $overtime_in ==  null && $overtime_out == null) {
        return true;
    } else {
        return false;
    }
}



function clear_locks()
{
    $lock = Lock::find(1);
    $lock->upload = 0;
    $lock->build = 0;
    $lock->payroll = 0;
    $lock->save();
}

function is_lock()
{
    $lock = Lock::find(1);
    if ($lock->upload == 1) return true;
    else return false;
}
function langsungLembur($second_out, $tgl, $shift, $jabatan, $placement_id)
{
    $is_saturday = is_saturday($tgl, $shift);

    if (is_jadwal_khusus_25_desember_2026($tgl) && $shift === 'Pagi' && $second_out != null) {
        if (strtotime($second_out) < strtotime('16:00:00')) {
            return 0;
        }

        return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('15:30:00')) / 60;
    }

    $data = cek_hari_khusus($tgl);
    if ($data) {
        $tgl_khusus = $data->date;
    } else {
        $tgl_khusus = null;
    }

    // betulin
    if ($second_out != null) {

        $t2 = strtotime($second_out);
        if (!$is_saturday && $shift == 'Pagi' && $t2 < strtotime('04:00:00')) {
            $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('00:00:00')) / 60;
            $diff = $diff + 7;
            return $diff;
        }
    }
    if (is_puasa($tgl) && $jabatan != 17 && $jabatan != 18 && $jabatan != 19 && $jabatan != 20) {
        if ($second_out != null) {
            $lembur = 0;
            $t2 = strtotime($second_out);
            if ($jabatan == 17) {
                if ($shift == 'Pagi') {
                    if ($is_saturday) {
                        // rubah disini utk perubahan jam lembur satpam
                        if ($t2 < strtotime('17:30:00')) {
                            // dd($t2, 'bukan sabtu');

                            return $lembur = 0;
                        } else {
                            // $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('17:00:00'))/60;
                            // return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('16:30:00')) / 60;
                            return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('17:00:00')) / 60;
                        }
                    } else {
                        if ($t2 < strtotime('20:30:00') && $t2 > strtotime('12:00:00')) {
                            // dd($t2, 'bukan sabtu');
                            return $lembur = 0;
                        } else {
                            if ($t2 <= strtotime('23:59:00') && $t2 >= strtotime('20:30:00')) {

                                // mk

                                // return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('19:30:00')) / 60;
                                return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('20:00:00')) / 60;
                            } else {

                                return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('00:00:00')) / 60 + 3.5;
                            }
                        }
                        // kl
                    }
                } else {
                    if ($is_saturday) {
                        // rubah disini utk perubahan jam lembur satpam malam
                        if ($t2 < strtotime('05:00:00')) {
                            return $lembur = 0;
                        } else {
                            // $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('05:00:00'))/60;
                            return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('04:30:00')) / 60;
                        }
                    } else {
                        if ($t2 < strtotime('08:00:00')) {
                            return $lembur = 0;
                        } else {
                            // $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('08:00:00'))/60;
                            return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('07:30:00')) / 60;
                        }
                    }
                }
            } else {
                if ($shift == 'Pagi') {
                    // Shift Pagi
                    if ($is_saturday) {
                        // if ($tgl == '2025-09-05') {
                        if ($tgl == $tgl_khusus) {
                            // rubah disini jika ada perubahan jam lembur
                            // ini perhitungan utk hari 08:00 - 15:30
                            // di hitung hari 6 jam, untuk lembur mulai 15:30
                            if ($t2 < strtotime('13:30:00')) {
                                return $lembur = 0;
                            }
                            $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('13:30:00')) / 60;
                        } else {
                            if ($t2 < strtotime('13:30:00')) {
                                return $lembur = 0;
                            }
                            $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('13:30:00')) / 60;
                        }
                    } else {
                        if ($t2 < strtotime('15:30:00')) {
                            return $lembur = 0;
                        }
                        $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('15:30:00')) / 60;
                    }
                } else {
                    //Shift Malam
                    if ($is_saturday) {
                        // if ($t2 < (strtotime('00:30:00') && $t2 <= strtotime('23:59:00')) || ($t2 > strtotime('15:00:00') && $t2 < strtotime('23:59:00'))) {
                        //     return $lembur = 0;
                        // }
                        // if ( $t2 <= strtotime('23:29:00'))  || ($t2 > strtotime('15:00:00') && $t2 < strtotime('23:29:00')) {
                        //     return $lembur = 0;
                        // }
                        $t23_29 = strtotime('23:29:00');
                        $t23_30 = strtotime('23:30:00');
                        $t23_00 = Carbon::parse('23:00:00');
                        $t00_00 = strtotime('00:00:00');
                        $t05_00 = strtotime('05:00:00');

                        $t2 = strtotime($second_out);
                        $t20_00 = strtotime('20:00:00');
                        $t23_29 = strtotime('23:29:00');
                        $t23_59 = strtotime('23:59:00');

                        // Jika $t2 berada di antara 22:00:00 dan 23:29:00, lembur = 0
                        if ($t2 >= $t20_00 && $t2 <= $t23_59) {
                            return $lembur = 0;
                        }


                        // if ($t2 >= strtotime('23:30:00') || ($t2 >= strtotime('00:00:00') && $t2 <= $t05_00)) {
                        //     $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->addDay()->diffInMinutes($t23_00) / 60;
                        // }
                        if ($t2 >= strtotime('00:00:00') && $t2 <= $t05_00) {
                            // $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->addDay()->diffInMinutes($t23_00) / 60;
                            $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->addDay()->diffInMinutes(Carbon::parse('23:30:00')) / 60;
                        }
                        if ($t2 >= strtotime('23:30:00')) {
                            $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes($t23_00) / 60;
                        }

                        // Default jika tidak masuk kondisi apapun
                    } else {
                        // if ($t2 < strtotime('05:00:00') && $t2 <= strtotime('23:29:00')) {
                        //     return $lembur = 0;
                        // }
                        if ($t2 < strtotime('06:00:00')) {
                            return $lembur = 0;
                        }
                        $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('05:30:00')) / 60;
                    }
                }
            }
            if (isset($diff) && $diff !== null) return $diff;
            // return $diff;
        } else {
            return $lembur = 0;
        }
    } else {

        if ($second_out != null) {

            $lembur = 0;

            $t2 = strtotime($second_out);
            // ini puasa kah
            if ($jabatan == 17) {
                if ($shift == 'Pagi') {
                    if ($is_saturday) {
                        // rubah disini utk perubahan jam lembur satpam
                        if ($t2 < strtotime('17:30:00')) {
                            // dd($t2, 'bukan sabtu');

                            return $lembur = 0;
                        } else {
                            // $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('17:00:00'))/60;
                            // return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('16:30:00')) / 60;
                            return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('17:00:00')) / 60;
                        }
                    } else {
                        if ($t2 < strtotime('20:30:00') && $t2 > strtotime('12:00:00')) {
                            // dd($t2, 'bukan sabtu');
                            return $lembur = 0;
                        } else {
                            if ($t2 <= strtotime('23:59:00') && $t2 >= strtotime('20:30:00')) {

                                // mk

                                // return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('19:30:00')) / 60;
                                return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('20:00:00')) / 60;
                            } else {

                                return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('00:00:00')) / 60 + 3.5;
                            }
                        }
                        // kl
                    }
                } else {
                    if ($is_saturday) {
                        // rubah disini utk perubahan jam lembur satpam malam
                        if ($t2 < strtotime('05:30:00')) {
                            return $lembur = 0;
                        } else {
                            // $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('05:00:00'))/60;
                            return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('05:00:00')) / 60;
                        }
                    } else {
                        if ($t2 < strtotime('08:30:00')) {
                            return $lembur = 0;
                        } else {
                            // $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('08:00:00'))/60;
                            return Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('08:00:00')) / 60;
                        }
                    }
                }
            } else {
                if ($shift == 'Pagi') {
                    // Shift Pagi

                    if ($is_saturday) {

                        // if ($tgl == '2025-09-05') {
                        if ($tgl == $tgl_khusus) {
                            // rubah disini jika ada perubahan jam lembur
                            // ini perhitungan utk hari 08:00 - 15:30
                            // di hitung hari 6 jam, untuk lembur mulai 15:30

                            if ($t2 < strtotime('15:30:00')) {
                                return $lembur = 0;
                            }
                            $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('15:00:00')) / 60;
                        } else {
                            if ($t2 < strtotime('15:30:00')) {
                                return $lembur = 0;
                            }
                            $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('15:00:00')) / 60;
                        }
                    } else {
                        if ($t2 < strtotime('17:30:00')) {
                            return $lembur = 0;
                        }
                        $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('17:00:00')) / 60;
                    }
                } else {
                    //Shift Malam
                    if ($is_saturday) {
                        if ($t2 < (strtotime('00:30:00') && $t2 <= strtotime('23:59:00')) || ($t2 > strtotime('15:00:00') && $t2 < strtotime('23:59:00'))) {
                            return $lembur = 0;
                        }
                        $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('00:00:00')) / 60;
                    } else {
                        if ($t2 < strtotime('05:30:00') && $t2 <= strtotime('23:59:00')) {
                            return $lembur = 0;
                        }
                        $diff = Carbon::parse(pembulatanJamOvertimeOut($second_out))->diffInMinutes(Carbon::parse('05:00:00')) / 60;
                    }
                }
            }

            return $diff;
        } else {
            return $lembur = 0;
        }
    }
}

function tgl_doang($tgl)
{
    $dt = Carbon::parse($tgl);
    return $dt->day;
}

function hitung_jam_kerja($first_in, $first_out, $second_in, $second_out, $late, $shift, $tgl, $jabatan, $placement_id)
{
    // dd($total_late);

    $perJam = 60;
    $is_saturday = is_saturday($tgl, $shift);
    $is_sunday = is_sunday($tgl);
    $is_friday = is_friday($tgl);
    $jam_kerja_jumat = is_jadwal_khusus_25_desember_2026($tgl) && $shift === 'Pagi' ? 6 : 7.5;

    if (is_puasa($tgl)) {

        if ($late == null) {
            if ($shift == 'Pagi') {
                if ($is_saturday) {
                    $jam_kerja = 6;
                } elseif ($is_friday) {
                    $jam_kerja = $jam_kerja_jumat;
                } else {
                    $jam_kerja = 8;
                }
            } else {
                $jam_kerja = 8;
                if ($is_saturday) {
                    $jam_kerja = 6;
                } else {
                    $jam_kerja = 8;
                }
            }
        } else {
            // check late kkk
            $total_late = late_check_jam_kerja_only($first_in, $first_out, $second_in, $second_out, $shift, $tgl, $jabatan, $placement_id);
            //    dd($first_in, $first_out, $second_in, $second_out);
            //jok
            // if ($jabatan != 17 || $jabatan != 18 || $jabatan != 19 || $jabatan != 20) $total_late = 0;
            if ($jabatan == 17 || $jabatan == 18 || $jabatan == 19 || $jabatan == 20) $total_late = 0;
            if ($second_in === null && $second_out === null && ($first_in === null && $first_out === null)) {
                $jam_kerja = 0;
            } elseif (($second_in === null && $second_out === null) || ($first_in === null && $first_out === null)) {
                if ($is_saturday) {
                    if ($first_in === null && $first_out === null) {
                        $jam_kerja = 2 - $total_late;
                        // $jam_kerja = 2 ;
                    } else {
                        $jam_kerja = 4 - $total_late;
                        // $jam_kerja = 4 ;
                    }
                } else {
                    $jam_kerja = 4 - $total_late;
                    // $jam_kerja = 4 ;
                }
            } else {
                if ($shift == 'Pagi') {
                    if ($is_saturday) {
                        $jam_kerja = 6 - $total_late;
                    } elseif ($is_friday) {
                        $jam_kerja = $jam_kerja_jumat - $total_late;
                    } else {
                        $jam_kerja = 8 - $total_late;
                    }
                } else {
                    if ($is_saturday) {
                        $jam_kerja = 6 - $total_late;
                    } else {
                        $jam_kerja = 8 - $total_late;
                    }
                }
            }
        }
    } else {
        // if ($late == null) {
        if ($late == null && !(($second_in === null && $second_out === null) || ($first_in === null && $first_out === null))) {

            if ($shift == 'Pagi') {
                if ($is_saturday) {
                    $jam_kerja = 6;
                } elseif ($is_friday) {
                    $jam_kerja = $jam_kerja_jumat;
                } else {
                    $jam_kerja = 8;
                }
            } else {
                $jam_kerja = 8;
                if ($is_saturday) {
                    $jam_kerja = 6;
                } else {
                    $jam_kerja = 8;
                }
            }
        } else {
            // check late kkk
            $total_late = late_check_jam_kerja_only($first_in, $first_out, $second_in, $second_out, $shift, $tgl, $jabatan, $placement_id);
            //    dd($first_in, $first_out, $second_in, $second_out);
            //jok
            // if ($data->user_id == 11604) {
            //     dd($hasil['jam_kerja'], $hasil['terlambat']);
            // }
            if ($second_in === null && $second_out === null && ($first_in === null && $first_out === null)) {
                $jam_kerja = 0;
            } elseif (($second_in === null && $second_out === null) || ($first_in === null && $first_out === null)) {
                if ($is_saturday) {
                    if ($first_in === null && $first_out === null) {
                        $jam_kerja = 2 - $total_late;
                        // $jam_kerja = 2 ;
                    } else {
                        $jam_kerja = 4 - $total_late;
                        // $jam_kerja = 4 ;
                    }
                } else {
                    $jam_kerja = 4 - $total_late;
                    // $jam_kerja = 4 ;
                }
            } else {
                if ($shift == 'Pagi') {
                    if ($is_saturday) {
                        $jam_kerja = 6 - $total_late;
                    } elseif ($is_friday) {
                        $jam_kerja = $jam_kerja_jumat - $total_late;
                    } else {
                        $jam_kerja = 8 - $total_late;
                    }
                } else {
                    if ($is_saturday) {
                        $jam_kerja = 6 - $total_late;
                    } else {
                        $jam_kerja = 8 - $total_late;
                    }
                }
            }
        }
    }



    // lolo
    // if ($is_sunday) {

    //     $jam_kerja *= 2;
    // }

    if ($jabatan == 17 && $is_sunday == false) {
        $jam_kerja = 12;
        // $jam_kerja = $jam_kerja - $total_late;
    }
    if (is_jadwal_khusus_25_desember_2026($tgl)) {
        $jam_kerja = min($jam_kerja, 6);
    }
    return $jam_kerja;
}

function karyawan_allow_edit($id, $role)
{
    $data = Karyawan::find($id);
    if ($role < 3 && $data->gaji_pokok > 4500000) {
        return 0;
    } else {
        return 1;
    }
}

function checkNonRegisterUser()
{
    $rekap = Yfrekappresensi::distinct('user_id')->get('user_id');
    $array = [];
    foreach ($rekap as $r) {
        $karyawan = Karyawan::where('id_karyawan', $r->user_id)->first();
        if ($karyawan === null) {
            $array[] = [
                'Karyawan_id' => $r->user_id,
            ];
        }
    }
    return $array;
}

function lamaBekerjaBlacklistResigned($tglJoin, $tglResignedBlacklist)
{
    $date = Carbon::parse($tglJoin);
    $tglResigned = Carbon::parse($tglResignedBlacklist);
    $diff = $date->diffIndays($tglResigned);
    $tahun = floor($diff / 365);
    if ($diff < 30) {
        return $diff . ' Hari';
    }
    if ($tahun < 1) {
        $month = floor($diff / 30);
        return (int) $month . ' Bulan';
    }
    $month = floor(($diff % ($tahun * 365)) / 30);
    return (int) $tahun . ' Tahun ' . (int) $month . ' Bulan';
}

function lamaBekerja($tgl)
{
    $date = Carbon::parse($tgl);
    $now = Carbon::now();
    $diff = $date->diffIndays($now);
    $tahun = floor($diff / 365);
    if ($diff < 30) {
        return $diff . ' Hari';
    }
    if ($tahun < 1) {
        $month = floor($diff / 30);
        return (int) $month . ' Bulan';
    }
    $month = floor(($diff % ($tahun * 365)) / 30);
    return (int) $tahun . ' Tahun ' . (int) $month . ' Bulan';
}

function isDesktop()
{
    if (auth()->user()->device == 1) {
        return 1;
    } else {
        return 0;
    }
}

function namaDiAside($nama)
{
    if ($nama != null) {
        $arrJam = explode(' ', $nama);
        if (count($arrJam) == 1) {
            return $arrJam[0];
        } else {
            return $arrJam[0] . ' ' . $arrJam[1];
        }
    } else {
        return 'No Name';
    }
}

function generatePassword($tgl)
{
    if ($tgl != null) {
        $arrJam = explode('-', fixTanggal($tgl));
        $year = substr($arrJam[0], 2);
        return $arrJam[2] . $arrJam[1] . $year;
    }
}

function fixTanggal($tgl)
{
    if ($tgl != null) {
        $arrJam = explode('-', $tgl);
        if ((int) $arrJam[1] < 10) {
            $month = '0' . (int) $arrJam[1];
        } else {
            $month = $arrJam[1];
        }
        if ((int) $arrJam[2] < 10) {
            $date = '0' . (int) $arrJam[2];
        } else {
            $date = $arrJam[2];
        }

        return $arrJam[0] . '-' . $month . '-' . $date;
    }
}

function monthYear($tgl)
{
    $month = Carbon::parse($tgl)->format('F');
    $year = Carbon::parse($tgl)->format('Y');
    return $month . ' ' . $year;
}

function getBulan($tgl)
{
    $arrJam = explode('-', $tgl);
    return $arrJam[1];
}

function addZeroToMonth($tgl)
{
    if ($tgl != null) {
        if ($tgl < 10) {
            return '0' . $tgl;
        } else {
            return $tgl;
        }
    }
}

function getTahun($tgl)
{
    $arrJam = explode('-', $tgl);
    return $arrJam[0];
}

function buatTanggal($tgl)
{
    $arrJam = explode('-', $tgl);
    return $arrJam[0] . '-' . $arrJam[1] . '-01';
}

function pembulatanJamOvertimeIn($jam)
{
    // try {

    $arrJam = explode(':', $jam);
    if ((int) $arrJam[1] <= 3) {
        $tambahJam = (int) $arrJam[0];
        if ($tambahJam < 10) {
            $strJam = '0' . strval($tambahJam) . ':';
        } else {
            $strJam = strval($tambahJam) . ':';
        }
        return $strJam . '00:00';
    } elseif ((int) $arrJam[1] <= 33) {
        if ((int) $arrJam[0] < 10) {
            return $menit = '0' . $arrJam[0] . ':30:00';
        } else {
            return $menit = $arrJam[0] . ':30:00';
        }
    } else {
        $tambahJam = (int) $arrJam[0] + 1;
        if ($tambahJam < 10) {
            $strJam = '0' . strval($tambahJam) . ':';
        } else {
            $strJam = strval($tambahJam) . ':';
        }
        return $strJam . '00:00';
    }
    // } catch (\Exception $e) {
    //     return $e->getMessage();
    // }
}

function pembulatanJamOvertimeOut($jam)
{
    $arrJam = explode(':', $jam);
    try {
        // if (!$arrJam[1]) dd($jam);

        if ((int) $arrJam[1] >= 30) {
            if ((int) $arrJam[0] < 10) {
                return $menit = '0' . (int) $arrJam[0] . ':30:00';
            } else {
                return $menit = $arrJam[0] . ':30:00';
            }
        } else {
            if ((int) $arrJam[0] < 10) {
                return $menit = '0' . (int) $arrJam[0] . ':00:00';
            } else {
                return $menit = $arrJam[0] . ':00:00';
            }
        }
    } catch (\Exception $e) {
        return $e->getMessage();
    }
}

function hitungLembur($overtime_in, $overtime_out)
{
    if ($overtime_in != '' || $overtime_out != '') {
        $t1 = strtotime(pembulatanJamOvertimeIn($overtime_in));
        $t2 = strtotime(pembulatanJamOvertimeOut($overtime_out));

        $diff = gmdate('H:i:s', $t2 - $t1);
        $diff = explode(':', $diff);
        $jam = (int) $diff[0];
        $menit = (int) $diff[1];
        // if ( $menit<30 ) {
        //     $menit = 0;
        // } else {
        //     $menit = 30;
        // }
        $totalMenit = $jam * 60 + $menit;

        return $totalMenit;
    } else {
        return 0;
    }
}

function fixTrimTime($data)
{
    return $data . ':00';
}

function trimTime($data)
{
    return Str::substr($data, 0, 5);
}

function late_check_jam_kerja_only($first_in, $first_out, $second_in, $second_out, $shift, $tgl, $jabatan, $placement_id)
{
    $late_1 = 0;
    $late_2 = 0;
    $late_3 = 0;
    $late_4 = 0;
    $late1 = checkFirstInLate($first_in, $shift, $tgl, $placement_id);
    $late2 = checkFirstOutLate($first_out, $shift, $tgl, $jabatan, $placement_id);
    $late3 = checkSecondInLate($second_in, $shift, $first_out, $tgl, $jabatan, $placement_id);
    $late4 = checkSecondOutLate($second_out, $shift, $tgl, $jabatan, $placement_id);

    // if (is_sunday($tgl) && (trim($jabatan) == 'Driver' || trim($jabatan) == 'Koki' || trim($jabatan) == 'Dapur Kantor' || trim($jabatan) == 'Dapur Pabrik')) {
    //     return 0;
    // } else {
    //     return $late1 + $late2 + $late3 + $late4;
    // }

    return $late1 + $late2 + $late3 + $late4;
}

function late_check_jam_lembur_only($overtime_in, $shift, $date)
{
    return checkOvertimeInLate($overtime_in, $shift, $date);
}

function is_jabatan_khusus($jabatan)
{
    // $jabatan = Karyawan::where('id_karyawan', $id)->first();
    switch ($jabatan) {
        case 17:
            $jabatan_khusus = 1;
            break;
        case 18:
            $jabatan_khusus = 1;
            break;
        case 19:
            $jabatan_khusus = 1;
            break;
        case 20:
            $jabatan_khusus = 1;
            break;
        case 21:
            $jabatan_khusus = 1;
            break;
        case 22:
            $jabatan_khusus = 1;
            break;

        default:
            $jabatan_khusus = 0;
    }
    return $jabatan_khusus;
}

function late_check_detail($first_in, $first_out, $second_in, $second_out, $overtime_in, $shift, $tgl, $id)
{
    // bugs
    $hari_khusus = cek_hari_khusus($tgl);
    $setengah_hari = (
        ($first_in === null && $first_out !== null) ||
        ($second_in === null && $second_out === null)
    );
    if ($hari_khusus) {
        if ($tgl === $hari_khusus->date && !$setengah_hari) {
            return $late = 0;
        }
    }
    try {
        $data_jabatan = Karyawan::where('id_karyawan', $id)->first();
        $jabatan = $data_jabatan->jabatan_id;
        $jabatan_khusus = is_jabatan_khusus($jabatan);
    } catch (\Exception $e) {
        dd('ID karyawan tidak ada dalam database = ', $id);
        return $e->getMessage();
    }

    $late5 = null;

    // if(($second_in === null && $second_out === null) || ($first_in === null && $first_out === null)){
    if (($second_in === '' && $second_out === '') || ($first_in === '' && $first_out === '')) {
        // $data->late = 1;
        // dd($data->late, $data->user_id);
        return $late = 1;
    }

    if (checkFirstInLate($first_in, $shift, $tgl, get_placement($id))) {
        //  return $late = $late + 1;
        return $late = 1;
        // $late1 = 1;
    }
    if (checkFirstOutLate($first_out, $shift, $tgl, $jabatan_khusus, get_placement($id))) {
        // if ($jabatan_khusus == '') {
        //     return $late = 1;
        // }
        return $late = 1;
    }
    if (checkSecondOutLate($second_out, $shift, $tgl, $jabatan, get_placement($id))) {
        //  return $late = $late + 1;
        // if ($jabatan_khusus != '1') {
        //     return $late = 1;
        // }
        return $late = 1;

        // return $late = 1;
        // $late3 = 1;
    }

    // if ( checkOvertimeInLate( $overtime_in, $shift, $tgl ) ) {
    //     return $late = 1;
    // }
    if (checkSecondInLate($second_in, $shift, $first_out, $tgl, $jabatan_khusus, get_placement($id))) {
        // return $late = $late + 1 ;

        // if ($jabatan_khusus == '') {
        //     return $late = 1;
        // }
        return $late = 1;
        // $late5 = 1;
    }

    if ($second_in == null && $second_out == null) {
        return $late = 1;
    }
    if ($first_in == null && $first_out == null) {
        return $late = 1;
    }
    // $late = $late1 + $late2 + $late3+ $late4 + $late5 ;
    // return $late;
}

// ook

function hoursToMinutes($jam)
{
    $arrJam = explode(':', $jam);
    $minJam = (int) $arrJam[0] * 60;
    $min = (int) $arrJam[1];
    return $minJam + $min;
}

function checkFirstInLate($check_in, $shift, $tgl, $placement_id)
{
    $is_saturday = is_saturday($tgl, $shift);
    $is_sunday = is_sunday($tgl);
    $is_friday = is_friday($tgl);
    // rubah angka ini utk bulan puasa
    $test = $placement_id;
    if (is_puasa($tgl)) {
        $jam_mulai_pagi = '07:03';
        $strtime_pagi = '07:03:00';
        $jam_mulai_sore = '20:03';
        $strtime_sore = '20:03:00';
        $jam_mulai_sore_sabtu = '16:03';
        $strtime_sore_sabtu = '16:03:00';
    } else {
        $jam_mulai_pagi = '08:03';
        $strtime_pagi = '08:03:00';
        $jam_mulai_sore = '20:03';
        $strtime_sore = '20:03:00';
        $jam_mulai_sore_sabtu = '17:03';
        $strtime_sore_sabtu = '17:03:00';
    }

    $perJam = 60;
    $late = null;

    if ($check_in != null) {
        if ($shift == 'Pagi') {
            // Shift Pagi
            if (Carbon::parse($check_in)->betweenIncluded('05:30', $jam_mulai_pagi)) {
                $late = null;
            } else {
                $t1 = strtotime($strtime_pagi);
                $t2 = strtotime($check_in);
                $diff = gmdate('H:i:s', $t2 - $t1);
                $late = ceil(hoursToMinutes($diff) / $perJam);
                if ($late <= 5 && $late > 3.5) {
                    if ($is_friday) {
                        $late = 3.5;
                    } else {
                        $late = 4;
                    }
                } elseif ($late > 5) {
                    if ($is_friday) {
                        $late = $late - 1.5;
                    } else {
                        $late = $late - 1;
                    }
                }
            }
        } else {
            if ($is_saturday) {
                if (Carbon::parse($check_in)->betweenIncluded('14:00', $jam_mulai_sore_sabtu)) {
                    $late = null;
                } else {
                    $t1 = strtotime($strtime_sore_sabtu);
                    $t2 = strtotime($check_in);

                    $diff = gmdate('H:i:s', $t2 - $t1);
                    $late = ceil(hoursToMinutes($diff) / $perJam);
                }
            } else {
                if (Carbon::parse($check_in)->betweenIncluded('16:00', $jam_mulai_sore)) {
                    $late = null;
                } else {
                    $t1 = strtotime($strtime_sore);
                    $t2 = strtotime($check_in);

                    $diff = gmdate('H:i:s', $t2 - $t1);
                    $late = ceil(hoursToMinutes($diff) / $perJam);
                }
            }
        }
    }
    return $late;
}

function checkFirstOutLate($first_out, $shift, $tgl, $jabatan, $placement_id)
{
    $perJam = 60;
    $late = null;

    $is_saturday = is_saturday($tgl, $shift);


    if (is_puasa($tgl)) {
        if (is_jabatan_khusus($jabatan) == 1) {
            $late = null;
        } else {
            if ($first_out != null) {
                if ($shift == 'Pagi') {
                    // Shift Pagi
                    if (Carbon::parse($first_out)->betweenIncluded('08:00', '11:29')) {
                        $t1 = strtotime('11:30:00');
                        $t2 = strtotime($first_out);

                        $diff = gmdate('H:i:s', $t1 - $t2);
                        $late = ceil(hoursToMinutes($diff) / $perJam);
                    } else {
                        $late = null;
                    }
                } else {

                    if (Carbon::parse($first_out)->betweenIncluded('00:00', '02:29')) {
                        $t1 = strtotime('02:30:00');
                        $t2 = strtotime($first_out);

                        $diff = gmdate('H:i:s', $t1 - $t2);
                        $late = ceil(hoursToMinutes($diff) / $perJam);
                    } else {
                        $late = null;
                    }
                }
            }
        }
    } else {
        if (is_jabatan_khusus($jabatan) == 1) {
            $late = null;
        } else {
            if ($first_out != null) {
                if ($shift == 'Pagi') {
                    // Shift Pagi
                    if (Carbon::parse($first_out)->betweenIncluded('08:00', '11:29')) {
                        $t1 = strtotime('11:30:00');
                        $t2 = strtotime($first_out);

                        $diff = gmdate('H:i:s', $t1 - $t2);
                        $late = ceil(hoursToMinutes($diff) / $perJam);
                    } else {
                        $late = null;
                    }
                } else { // shift malam
                    if ($is_saturday) {
                        if (Carbon::parse($first_out)->betweenIncluded('17:01', '20:29')) {
                            $t1 = strtotime('20:30:00');
                            $t2 = strtotime($first_out);

                            $diff = gmdate('H:i:s', $t1 - $t2);
                            $late = ceil(hoursToMinutes($diff) / $perJam);
                        } else {
                            $late = null;
                        }
                    } else {
                        if (Carbon::parse($first_out)->betweenIncluded('20:00', '23:29')) {
                            $t1 = strtotime('23:30:00');
                            $t2 = strtotime($first_out);

                            $diff = gmdate('H:i:s', $t1 - $t2);
                            $late = ceil(hoursToMinutes($diff) / $perJam);
                        } else {
                            $late = null;
                        }
                    }
                }
            }
        }
    }
    return $late;
}

function checkSecondInLate($second_in, $shift, $firstOut, $tgl, $jabatan, $placement_id)
{
    $perJam = 60;
    $late = null;
    $is_saturday = is_saturday($tgl, $shift);


    if (is_puasa($tgl)) {
        if (is_jabatan_khusus($jabatan) == 1) {
            $late = null;
        } else {
            // jangan remark ini kalau ada error
            // $groupIstirahat;

            if ($second_in != null) {
                if ($shift == 'Pagi') {
                    if ($firstOut != null) {
                        if (Carbon::parse($firstOut)->betweenIncluded('08:00', '11:59')) {
                            $groupIstirahat = 1;
                        } elseif (Carbon::parse($firstOut)->betweenIncluded('12:00', '12:59')) {
                            $groupIstirahat = 2;
                        } else {
                            $groupIstirahat = 0;
                        }

                        // Shift Pagi ggg
                        if (is_friday($tgl)) {
                            if (Carbon::parse($second_in)->betweenIncluded('11:30', '13:03')) {
                                $late = null;
                            } else {
                                $t1 = strtotime('13:03:00');
                                $t2 = strtotime($second_in);
                                $diff = gmdate('H:i:s', $t2 - $t1);
                                $late = ceil(hoursToMinutes($diff) / $perJam);
                            }
                        } else {
                            if ($groupIstirahat == 1) {
                                if (Carbon::parse($second_in)->betweenIncluded('08:00', '12:33')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('12:33:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } elseif ($groupIstirahat == 2) {
                                if (Carbon::parse($second_in)->betweenIncluded('11:00', '13:03')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('13:03:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } else {
                                $late = null;
                            }
                        }
                    } else {
                        //jika first out null
                        if (Carbon::parse($second_in)->betweenIncluded('08:00', '13:03')) {
                            $late = null;
                        } else {
                            $t1 = strtotime('13:03:00');
                            $t2 = strtotime($second_in);

                            $diff = gmdate('H:i:s', $t2 - $t1);
                            $late = ceil(hoursToMinutes($diff) / $perJam);
                        }
                        // if ($shift == 'Pagi') {
                        //     if (Carbon::parse($second_in)->betweenIncluded('08:00', '13:03')) {
                        //         $late = null;
                        //     } else {
                        //         $t1 = strtotime('13:03:00');
                        //         $t2 = strtotime($second_in);

                        //         $diff = gmdate('H:i:s', $t2 - $t1);
                        //         $late = ceil(hoursToMinutes($diff) / $perJam);
                        //     }
                        // } else {

                        //     if (Carbon::parse($second_in)->betweenIncluded('00:00', '01:03')) {
                        //         $late = null;
                        //     } else {
                        //         $t1 = strtotime('01:03:00');
                        //         $t2 = strtotime($second_in);

                        //         $diff = gmdate('H:i:s', $t2 - $t1);
                        //         $late = ceil(hoursToMinutes($diff) / $perJam);
                        //     }
                        // }
                    }
                } else { // shift malam
                    if ($firstOut != null) {
                        if (Carbon::parse($firstOut)->betweenIncluded('01:00', '02:59')) {
                            $groupIstirahat = 1;
                        } elseif (Carbon::parse($firstOut)->betweenIncluded('03:00', '03:59')) {
                            $groupIstirahat = 2;
                        } else {
                            $groupIstirahat = 0;
                        }

                        // Shift Pagi ggg
                        if ($groupIstirahat == 1) {
                            if (Carbon::parse($second_in)->betweenIncluded('01:00', '03:29')) {
                                $late = null;
                            } else {
                                $t1 = strtotime('03:33:00');
                                $t2 = strtotime($second_in);

                                $diff = gmdate('H:i:s', $t2 - $t1);
                                $late = ceil(hoursToMinutes($diff) / $perJam);
                            }
                        } elseif ($groupIstirahat == 2) {
                            if (Carbon::parse($second_in)->betweenIncluded('03:00', '03:59')) {
                                $late = null;
                            } else {
                                $t1 = strtotime('04:03:00');
                                $t2 = strtotime($second_in);

                                $diff = gmdate('H:i:s', $t2 - $t1);
                                $late = ceil(hoursToMinutes($diff) / $perJam);
                            }
                        } else {
                            $late = null;
                        }
                    } else {
                        if (Carbon::parse($second_in)->betweenIncluded('02:30', '04:03')) {
                            $late = null;
                        } else {
                            $t1 = strtotime('04:03:00');
                            $t2 = strtotime($second_in);

                            $diff = gmdate('H:i:s', $t2 - $t1);
                            $late = ceil(hoursToMinutes($diff) / $perJam);
                        }
                    }
                }
            }
        }
    } else {
        if (is_jabatan_khusus($jabatan) == 1) {
            $late = null;
        } else {
            // jangan remark ini kalau ada error
            // $groupIstirahat;

            if ($second_in != null) {
                if ($shift == 'Pagi') {
                    if ($firstOut != null) {
                        if (Carbon::parse($firstOut)->betweenIncluded('08:00', '11:59')) {
                            $groupIstirahat = 1;
                        } elseif (Carbon::parse($firstOut)->betweenIncluded('12:00', '12:59')) {
                            $groupIstirahat = 2;
                        } else {
                            $groupIstirahat = 0;
                        }

                        // Shift Pagi ggg
                        if (is_friday($tgl)) {
                            if (Carbon::parse($second_in)->betweenIncluded('11:30', '13:03')) {
                                $late = null;
                            } else {
                                $t1 = strtotime('13:03:00');
                                $t2 = strtotime($second_in);
                                $diff = gmdate('H:i:s', $t2 - $t1);
                                $late = ceil(hoursToMinutes($diff) / $perJam);
                            }
                        } else {
                            if ($groupIstirahat == 1) {
                                if (Carbon::parse($second_in)->betweenIncluded('08:00', '12:33')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('12:33:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } elseif ($groupIstirahat == 2) {
                                if (Carbon::parse($second_in)->betweenIncluded('11:00', '13:03')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('13:03:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } else {
                                $late = null;
                            }
                        }
                    } else {
                        //jika first out null
                        if ($shift == 'Pagi') {
                            if (Carbon::parse($second_in)->betweenIncluded('08:00', '13:03')) {
                                $late = null;
                            } else {
                                $t1 = strtotime('13:03:00');
                                $t2 = strtotime($second_in);

                                $diff = gmdate('H:i:s', $t2 - $t1);
                                $late = ceil(hoursToMinutes($diff) / $perJam);
                            }
                        } else {
                            if ($is_saturday) {
                                if (Carbon::parse($second_in)->betweenIncluded('20:01', '22:03')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('22:03:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } else {
                                if (Carbon::parse($second_in)->betweenIncluded('00:00', '01:03')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('01:03:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            }
                        }
                    }
                } else { //shift Malam
                    if ($is_saturday) { //ini ya 
                        if ($firstOut != null) {
                            if (Carbon::parse($firstOut)->betweenIncluded('17:00', '20:59')) {
                                $groupIstirahat = 1;
                            } elseif (Carbon::parse($firstOut)->betweenIncluded('21:00', '22:00')) {
                                $groupIstirahat = 2;
                            } else {
                                $groupIstirahat = 0;
                            }
                            if ($groupIstirahat == 1) {
                                if (Carbon::parse($second_in)->betweenIncluded('17:00', '21:33')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('21:33:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } elseif ($groupIstirahat == 2) {
                                if (Carbon::parse($second_in)->betweenIncluded('21:00', '22:03')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('22:03:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } else {
                                $late = null;
                            }
                        } else {
                            //jika first out null


                            if (Carbon::parse($second_in)->betweenIncluded('20:30', '22:03')) {
                                $late = null;
                            } else {
                                $t1 = strtotime('22:03:00');
                                $t2 = strtotime($second_in);

                                $diff = gmdate('H:i:s', $t2 - $t1);
                                $late = ceil(hoursToMinutes($diff) / $perJam);
                            }
                        }
                    } else {
                        if ($firstOut != null) {
                            if (Carbon::parse($firstOut)->betweenIncluded('20:00', '23:59')) {
                                $groupIstirahat = 1;
                            } elseif (Carbon::parse($firstOut)->betweenIncluded('00:00', '00:59')) {
                                $groupIstirahat = 2;
                            } else {
                                $groupIstirahat = 0;
                            }

                            // Shift Pagi ggg
                            if (is_friday($tgl)) {
                                if (Carbon::parse($second_in)->betweenIncluded('23:30', '23:59') || Carbon::parse($second_in)->betweenIncluded('00:00', '01:03')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('01:03:00');
                                    $t2 = strtotime($second_in);
                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } else {
                                if ($groupIstirahat == 1) {
                                    if (Carbon::parse($second_in)->betweenIncluded('20:00', '23:59') || Carbon::parse($second_in)->betweenIncluded('00:00', '00:33')) {
                                        $late = null;
                                    } else {
                                        $t1 = strtotime('00:33:00');
                                        $t2 = strtotime($second_in);

                                        $diff = gmdate('H:i:s', $t2 - $t1);
                                        $late = ceil(hoursToMinutes($diff) / $perJam);
                                    }
                                } elseif ($groupIstirahat == 2) {
                                    if (Carbon::parse($second_in)->betweenIncluded('23:00', '23:59') || Carbon::parse($second_in)->betweenIncluded('00:00', '01:03')) {
                                        $late = null;
                                    } else {
                                        $t1 = strtotime('01:03:00');
                                        $t2 = strtotime($second_in);

                                        $diff = gmdate('H:i:s', $t2 - $t1);
                                        $late = ceil(hoursToMinutes($diff) / $perJam);
                                    }
                                } else {
                                    $late = null;
                                }
                            }
                        } else {
                            //jika first out null

                            if ($is_saturday) {
                                if (Carbon::parse($second_in)->betweenIncluded('20:01', '22:03')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('22:03:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            } else {
                                if (Carbon::parse($second_in)->betweenIncluded('23:30', '23:59') || Carbon::parse($second_in)->betweenIncluded('00:00', '01:03')) {
                                    $late = null;
                                } else {
                                    $t1 = strtotime('01:03:00');
                                    $t2 = strtotime($second_in);

                                    $diff = gmdate('H:i:s', $t2 - $t1);
                                    $late = ceil(hoursToMinutes($diff) / $perJam);
                                }
                            }
                        }
                    }
                }
            }
        }
    }
    return $late;
}

function checkSecondOutLate($second_out, $shift, $tgl, $jabatan, $placement_id)
{
    $is_saturday = is_saturday($tgl, $shift);

    if (is_puasa($tgl)) {
        $jam_secondOut_pagi = '15:29';
        $strtime_secondOut_pagi = '15:30:00';
        $jam_secondOut_pagi_sabtu = '13:29';
        $strtime_secondOut_pagi_sabtu = '13:30:00';

        $jam_secondOut_sore = '05:29';
        $strtime_secondOut_sore = '05:30:00';
        $jam_secondOut_sore_sabtu = '23:29';
        $strtime_secondOut_sore_sabtu = '23:30:00';
    } else {
        $jam_secondOut_pagi = '16:59';
        $strtime_secondOut_pagi = '17:00:00';
        $jam_secondOut_pagi_sabtu = '14:59';
        $strtime_secondOut_pagi_sabtu = '15:00:00';

        $jam_secondOut_sore = '04:59';
        $strtime_secondOut_sore = '05:00:00';
        $jam_secondOut_sore_sabtu = '23:59';
        $strtime_secondOut_sore_sabtu = '23:59:00';
    }
    if (is_jadwal_khusus_25_desember_2026($tgl) && $shift === 'Pagi') {
        $jam_secondOut_pagi = '15:29';
        $strtime_secondOut_pagi = '15:30:00';
    }
    $perJam = 60;
    $late = null;

    if ($second_out != null) {
        if ($shift == 'Pagi') {
            // Shift Pagioi
            if ($is_saturday) {

                if (Carbon::parse($second_out)->betweenIncluded('12:00', $jam_secondOut_pagi_sabtu)) {
                    $t1 = strtotime($strtime_secondOut_pagi_sabtu);
                    $t2 = strtotime($second_out);
                    //kkk
                    $diff = gmdate('H:i:s', $t1 - $t2);
                    $late = ceil(hoursToMinutes($diff) / $perJam);
                } else {
                    $late = null;
                }
            } else {
                if (Carbon::parse($second_out)->betweenIncluded('12:00', $jam_secondOut_pagi)) {
                    $t1 = strtotime($strtime_secondOut_pagi);
                    $t2 = strtotime($second_out);

                    $diff = gmdate('H:i:s', $t1 - $t2);
                    $late = ceil(hoursToMinutes($diff) / $perJam);
                } else if (Carbon::parse($second_out)->betweenIncluded('09:00', '11:59')) {
                    $t1 = strtotime('12:00:00');
                    $t2 = strtotime($second_out);

                    $diff = gmdate('H:i:s', $t1 - $t2);
                    $late = ceil(hoursToMinutes($diff) / $perJam + 4);
                } else {
                    $late = null;
                }
            }
        } else {
            if ($is_saturday) {
                // if (Carbon::parse($second_out)->betweenIncluded('19:00', '23:59') ) {
                if (Carbon::parse($second_out)->betweenIncluded('19:00', $jam_secondOut_sore_sabtu)) {
                    $t1 = strtotime($strtime_secondOut_sore_sabtu);
                    $t2 = strtotime($second_out);

                    $diff = gmdate('H:i:s', $t1 - $t2);
                    $late = ceil(hoursToMinutes($diff) / $perJam);
                } else {
                    $late = null;
                }
            } else {
                if (Carbon::parse($second_out)->betweenIncluded('00:00', $jam_secondOut_sore)) {
                    $t1 = strtotime($strtime_secondOut_sore);
                    $t2 = strtotime($second_out);

                    $diff = gmdate('H:i:s', $t1 - $t2);
                    $late = ceil(hoursToMinutes($diff) / $perJam);

                    // ook
                } elseif (Carbon::parse($second_out)->betweenIncluded('19:00', $jam_secondOut_sore_sabtu)) {
                    $t1 = strtotime($strtime_secondOut_pagi_sabtu);
                    $t2 = strtotime($second_out);

                    $diff = gmdate('H:i:s', $t1 - $t2);
                    $late = ceil(hoursToMinutes($diff) / $perJam) + 4;
                } else {
                    $late = null;
                }
            }
        }
    }
    return $late;
}

function checkOvertimeInLate($overtime_in, $shift, $tgl)
{
    $persetengahJam = 30;
    $late = null;
    if ($overtime_in != null) {
        if ($shift == 'Pagi') {
            // Shift Pagi
            if (Carbon::parse($overtime_in)->betweenIncluded('12:00', '18:33')) {
                $late = null;
            } else {
                $t1 = strtotime('18:33:00');
                $t2 = strtotime($overtime_in);

                $diff = gmdate('H:i:s', $t2 - $t1);
                $late = ceil(hoursToMinutes($diff) / $persetengahJam);
            }
        }
    }
    return $late;
}

function noScan($first_in, $first_out, $second_in, $second_out, $overtime_in, $overtime_out)
{
    if ($first_in != null && $second_out != null && $first_out == null && $second_in == null && (($overtime_in == null) & ($overtime_out != null) || ($overtime_in != null) & ($overtime_out == null))) {
        return 'No Scan';
    }
    if ($first_in != null && $second_out != null && $first_out == null && $second_in == null) {
        return null;
    }
    if (($first_in == null) & ($first_out != null) || ($first_in != null) & ($first_out == null)) {
        return 'No Scan';
    }
    if (($second_in == null) & ($second_out != null) || ($second_in != null) & ($second_out == null)) {
        return 'No Scan';
    }
    // if (( $second_in == null ) && ( $second_out == null )) {
    //     return 'No Scan';
    // }
    // if ( ( $first_in == null ) && ( $first_out == null ) ) {
    //     return 'No Scan';
    // }

    if (($overtime_in == null) & ($overtime_out != null) || ($overtime_in != null) & ($overtime_out == null)) {
        return 'No Scan';
    }
}

function titleCase($data)
{
    // $data1 =  Str::of( $data )->trim( '/' );
    return Str::of($data)
        ->trim('/')
        ->title();
}

function getLastIdKaryawan()
{
    return DB::table('karyawans')->max('id_karyawan');
}

function getNextIdKaryawan()
{
    return getLastIdKaryawan() + 1;
}

function format_tgl($tgl)
{
    if ($tgl) {
        return date('d-M-Y', strtotime($tgl));
    }
}

function format_tgl_hari($tgl)
{
    if ($tgl) {
        return date('D, d-M-Y', strtotime($tgl));
    }
}

function format_jam($jam)
{
    if ($jam) {
        return Carbon::createFromFormat('H:i:s', $jam)->format('H:i');
    }
}

function cek_hari_khusus($tgl)
{
    $data = Harikhusus::where('date', $tgl)->first();
    if ($data) {
        return $data;
    }
}

function is_jadwal_khusus_25_desember_2026($tgl)
{
    return $tgl === '2026-12-25';
}

function petakan_punch_malam_25_desember_2026($tgl, array $punchTimes)
{
    if (! is_jadwal_khusus_25_desember_2026($tgl)) {
        return null;
    }

    $punchTimes = array_values(array_filter(
        $punchTimes,
        fn ($time) => $time !== null && $time !== '',
    ));

    if ($punchTimes === [] || Carbon::parse($punchTimes[0])->betweenIncluded('05:30', '13:00')) {
        return null;
    }

    $first_in = $punchTimes[0];
    $first_out = null;
    $second_in = null;
    $second_out = null;

    foreach (array_slice($punchTimes, 1) as $time) {
        if (Carbon::parse($time)->betweenIncluded('15:00', '20:00')) {
            continue;
        }

        if (Carbon::parse($time)->betweenIncluded('20:01', '21:30')) {
            if ($first_out === null) {
                $first_out = $time;
            } else {
                $second_in = $time;
            }
        } elseif (Carbon::parse($time)->betweenIncluded('21:31', '23:59')) {
            if ($second_in === null) {
                $second_in = $time;
            }
        } else {
            $second_out = $time;
        }
    }

    return [
        'first_in' => $first_in,
        'first_out' => $first_out,
        'second_in' => $second_in,
        'second_out' => $second_out,
    ];
}

function is_punch_ganda_overtime_in_25_desember_2026($tgl, $secondOut, $overtimeIn)
{
    if ($tgl !== '2026-12-25' || $secondOut === null || $secondOut === '' || $overtimeIn === null || $overtimeIn === '') {
        return false;
    }

    $gapMenit = hoursToMinutes(Carbon::parse($overtimeIn)->format('H:i'))
        - hoursToMinutes(Carbon::parse($secondOut)->format('H:i'));

    return $gapMenit >= 0 && $gapMenit <= 10;
}

function is_friday($tgl)
{
    if (is_jadwal_khusus_25_desember_2026($tgl)) {
        return true;
    }

    $hari_khusus = cek_hari_khusus($tgl);
    if ($hari_khusus) {
        return $hari_khusus->is_friday;
    }
    // if ($tgl === '2025-09-05') {
    //     return false;
    // }
    if ($tgl) {
        return Carbon::parse($tgl)->isFriday();
    }
}

function is_saturday($tgl, $shift = null)
{
    if (is_jadwal_khusus_25_desember_2026($tgl)) {
        return $shift === 'Malam';
    }

    $hari_khusus = cek_hari_khusus($tgl);
    if ($hari_khusus) {
        return $hari_khusus->is_saturday;
    }
    // if ($tgl === '2025-09-05') {
    //     return true;
    // }
    if ($tgl) {
        // if ( Carbon::parse( $tgl )->isSaturday() ) {
        //     return true;
        // } else {
        //     return false;
        // }
        return Carbon::parse($tgl)->isSaturday();
    }
}
function is_sunday($tgl)
{
    $hari_khusus = cek_hari_khusus($tgl);
    if ($hari_khusus) {
        return $hari_khusus->is_sunday;
    }
    // if ($tgl === '2025-04-13') {
    //     return false;
    // }
    if ($tgl) {
        return Carbon::parse($tgl)->isSunday();
    }
}

function sp_recal_presensi()
{
    if (Schema::hasTable('table_name')) {
        // Do something if exists
    }
}
