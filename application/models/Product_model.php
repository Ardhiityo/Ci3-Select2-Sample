<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Product_model extends CI_Model
{
    private function baseQuery()
    {
        $this->db->from('products p');
        $this->db->join(
            'categories c',
            'c.id = p.category_id',
            'inner'
        );
    }

    private function applySearch($search)
    {
        if (! empty($search)) {
            $this->db->group_start();

            $this->db->like('p.nama_product', $search);
            $this->db->or_like('c.nama_category', $search);

            $this->db->group_end();
        }
    }

    public function countAll()
    {
        return $this->db
            ->count_all('products');
    }

    public function countFiltered($search)
    {
        $this->baseQuery();
        $this->applySearch($search);

        return $this->db->count_all_results();
    }

    public function getDatatable(
        $start,
        $length,
        $search,
        $orderColumn,
        $orderDir
    ) {
        $columns = array(
            0 => 'p.id',
            1 => 'p.nama_product',
            2 => 'c.nama_category',
        );

        $this->baseQuery();

        $this->db->select('
            p.id,
            p.nama_product,
            p.category_id,
            c.nama_category
        ');

        $this->applySearch($search);

        // Sorting menggunakan whitelist kolom
        if (isset($columns[$orderColumn])) {
            $this->db->order_by(
                $columns[$orderColumn],
                $orderDir
            );
        } else {
            $this->db->order_by('p.id', 'DESC');
        }

        // Pagination
        $this->db->limit($length, $start);

        return $this->db->get()->result_array();
    }

    public function getCategories()
    {
        return $this->db
            ->order_by('nama_category', 'ASC')
            ->get('categories')
            ->result_array();
    }

    public function getById($id)
    {
        return $this->db
            ->get_where('products', array('id' => $id))
            ->row_array();
    }

    public function categoryExists($id)
    {
        return $this->db
            ->where('id', $id)
            ->count_all_results('categories') > 0;
    }

    public function insert($data)
    {
        return $this->db->insert('products', $data);
    }

    public function update($id, $data)
    {
        return $this->db
            ->where('id', $id)
            ->update('products', $data);
    }

    public function delete($id)
    {
        return $this->db
            ->where('id', $id)
            ->delete('products');
    }

    public function searchCategories($search, $limit, $offset)
    {
        $this->db->select('id, nama_category');
        $this->db->from('categories');
        log_message('error', $search);
        if ($search !== '') {
            $this->db->like('nama_category', $search);
        }

        $this->db->order_by('nama_category', 'ASC');

        // Ambil satu data tambahan untuk mengetahui
        // apakah masih ada halaman berikutnya.
        $this->db->limit($limit + 1, $offset);

        return $this->db->get()->result_array();
    }
}
