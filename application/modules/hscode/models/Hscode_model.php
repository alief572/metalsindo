<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

class Hscode_model extends CI_Model
{
    protected $viewPermission   = 'Hscode.View';
    protected $addPermission    = 'Hscode.Add';
    protected $managePermission = 'Hscode.Manage';
    protected $deletePermission = 'Hscode.Delete';

    public function __construct()
    {
        parent::__construct();
        $this->table_name = 'hscode';
        $this->key        = 'id';
        $this->code       = 'local_code';
    }

    function generate_id($code = '')
    {
        $y = date('y');
        $count = 1;
        $maxID = $this->db->select("MAX(RIGHT(id,5)) as id")->from('hscode')->where(['SUBSTR(id,4,2)' => $y])->get()->row()->id;
        if ($maxID) {
            $count = $maxID + 1;
        }
        $newID = "HSC$y-" . str_pad((string) $count, 5, "0", STR_PAD_LEFT);
        return $newID;
    }

    /**
     * Daftar negara asal untuk BM With SKA.
     * Metalsindo memakai master_country (id_country = kode ISO2), bukan tabel countries milik HFG.
     * Alias id / country_code / name dipertahankan agar view add.php tidak perlu diubah.
     */
    public function get_countries()
    {
        return $this->db
            ->select('id_country AS id, id_country AS country_code, name_countr AS name')
            ->from('master_country')
            ->order_by('name_countr', 'ASC')
            ->get()
            ->result();
    }

    /** Material Level 4 (ms_inventory_category3) yang memakai HS Code ini. */
    public function get_materials_using($hscode_id)
    {
        return $this->db
            ->select('id_category3, nama, kode_barang')
            ->from('ms_inventory_category3')
            ->where('hscode', $hscode_id)
            ->where('deleted', '0')
            ->order_by('nama', 'ASC')
            ->get()
            ->result();
    }

    /**
     * BM % untuk ROS: baris BM pertama dari Origin pertama pada HS Code material (tanpa melihat negara supplier),
     * sama seperti New_ros_model::get_bm_persen di aplikasi HFG. Material tanpa HS Code atau tanpa baris BM = 0.
     */
    public function get_bm_persen($id_category3)
    {
        $mat = $this->db->select('hscode')->get_where('ms_inventory_category3', ['id_category3' => $id_category3])->row();
        if (!$mat || empty($mat->hscode)) {
            return 0;
        }

        $row = $this->db
            ->select('b.bm_value')
            ->from('hscode h')
            ->join('hscode_origin o', 'o.hscode_id = h.id')
            ->join('hscode_bm_origin b', 'b.hscode_origin_id = o.id')
            ->where('h.id', $mat->hscode)
            ->where('h.status', '1')
            ->order_by('o.id', 'ASC')
            ->order_by('b.id', 'ASC')
            ->limit(1)
            ->get()
            ->row();

        return $row ? (float) $row->bm_value : 0;
    }

    public function get_json_hscode()
    {
        $requestData = $_REQUEST;
        $status = (isset($requestData['status']) && $requestData['status'] !== '') ? $requestData['status'] : '1';
        $search = isset($requestData['search']['value']) ? $requestData['search']['value'] : '';
        $column = isset($requestData['order'][0]['column']) ? (int) $requestData['order'][0]['column'] : 1;
        $dir    = (isset($requestData['order'][0]['dir']) && strtolower($requestData['order'][0]['dir']) === 'desc') ? 'DESC' : 'ASC';
        $start  = isset($requestData['start']) ? (int) $requestData['start'] : 0;
        $length = isset($requestData['length']) ? (int) $requestData['length'] : 10;
        if ($length < 1) {
            $length = 10;
        }

        $st     = $this->db->escape($status);
        $string = $this->db->escape_like_str($search);

        // Satu baris per HS Code; Origin digabung dari hscode_origin + master_country.
        $sql = "SELECT h.*,
                GROUP_CONCAT(DISTINCT CONCAT(c.id_country, ' - ', c.name_countr) ORDER BY o.id SEPARATOR ', ') AS origins,
                (SELECT COUNT(*) FROM ms_inventory_category3 m WHERE m.hscode = h.id AND m.deleted = '0') AS jml_material
            FROM hscode h
            LEFT JOIN hscode_origin o ON o.hscode_id = h.id
            LEFT JOIN master_country c ON c.id_country = o.origin_id
            WHERE h.status = $st
            AND (h.local_code LIKE '%$string%'
                OR h.origin_code LIKE '%$string%'
                OR c.id_country LIKE '%$string%'
                OR c.name_countr LIKE '%$string%'
                OR h.brand LIKE '%$string%'
                OR h.description LIKE '%$string%')
            GROUP BY h.id";

        $totalData     = $this->db->query("SELECT COUNT(*) AS n FROM hscode WHERE status = $st")->row()->n;
        $totalFiltered = $this->db->query($sql)->num_rows();

        $columns_order_by = [
            0 => 'h.local_code',
            1 => 'h.local_code',
            2 => 'h.description',
            3 => 'h.origin_code',
            4 => 'origins',
            5 => 'h.brand',
        ];
        $order = isset($columns_order_by[$column]) ? $columns_order_by[$column] : 'h.local_code';

        $sql .= " ORDER BY $order $dir LIMIT $start, $length";
        $query = $this->db->query($sql);

        $data = [];
        $nomor = $start;
        $can_manage = has_permission($this->managePermission);
        $can_delete = has_permission($this->deletePermission);

        foreach ($query->result_array() as $row) {
            $nomor++;
            $buttons = '<a href="' . base_url('hscode/view/' . $row['id']) . '" class="btn btn-sm btn-primary" title="View"><i class="fa fa-eye"></i></a>';
            if ($can_manage) {
                $buttons .= ' <a href="' . base_url('hscode/edit/' . $row['id']) . '" class="btn btn-sm btn-success" title="Edit"><i class="fa fa-edit"></i></a>';
            }
            if ($can_delete) {
                $buttons .= ' <a href="javascript:void(0)" class="btn btn-sm btn-danger delete" title="Delete" data-id="' . $row['id'] . '" data-used="' . (int) $row['jml_material'] . '"><i class="fa fa-trash"></i></a>';
            }

            $data[] = [
                $nomor,
                htmlspecialchars((string) $row['local_code']),
                htmlspecialchars((string) $row['description']),
                htmlspecialchars((string) $row['origin_code']),
                htmlspecialchars((string) ($row['origins'] ?: '-')),
                htmlspecialchars((string) $row['brand']),
                '<div class="text-center" style="white-space:nowrap">' . $buttons . '</div>',
            ];
        }

        echo json_encode([
            'draw'            => isset($requestData['draw']) ? intval($requestData['draw']) : 0,
            'recordsTotal'    => intval($totalData),
            'recordsFiltered' => intval($totalFiltered),
            'data'            => $data,
        ]);
    }
}
