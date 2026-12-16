<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Products extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('Product_model', 'product');
    }

    private function jsonResponse($data, $status = 200)
    {
        return $this->output
            ->set_content_type('application/json')
            ->set_status_header($status)
            ->set_output(json_encode($data));
    }

    public function index()
    {
        $data['categories'] = $this->product->getCategories();

        $this->load->view('welcome_message', $data);
    }

    /**
     * DataTables Server-Side
     */
    public function datatable()
    {
        $draw = (int) $this->input->post('draw');

        $start = max(0, (int) $this->input->post('start'));

        $length = (int) $this->input->post('length');

        // Batasi jumlah data per request
        $length = max(1, min($length, 100));

        $searchData = $this->input->post('search');

        $search = isset($searchData['value'])
            ? trim($searchData['value'])
            : '';

        $orderData = $this->input->post('order');

        $orderColumn = isset($orderData[0]['column'])
            ? (int) $orderData[0]['column']
            : 0;

        $orderDir = isset($orderData[0]['dir'])
            && strtolower($orderData[0]['dir']) === 'asc'
            ? 'ASC'
            : 'DESC';

        $recordsTotal = $this->product->countAll();

        $recordsFiltered = $this->product->countFiltered(
            $search
        );

        $data = $this->product->getDatatable(
            $start,
            $length,
            $search,
            $orderColumn,
            $orderDir
        );

        return $this->jsonResponse(array(
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data
        ));
    }

    /**
     * Create Product
     */
    public function store()
    {
        $this->form_validation->set_rules(
            'nama_product',
            'Nama Produk',
            'required|trim|max_length[150]'
        );

        $this->form_validation->set_rules(
            'category_id',
            'Kategori',
            'required|integer'
        );

        if (! $this->form_validation->run()) {
            return $this->jsonResponse(array(
                'status' => false,
                'message' => validation_errors()
            ), 422);
        }

        $categoryId = (int) $this->input->post('category_id');

        if (! $this->product->categoryExists($categoryId)) {
            return $this->jsonResponse(array(
                'status' => false,
                'message' => 'Kategori tidak ditemukan.'
            ), 422);
        }

        $data = array(
            'nama_product' => $this->input->post('nama_product', TRUE),
            'category_id' => $categoryId,
        );

        $this->product->insert($data);

        return $this->jsonResponse(array(
            'status' => true,
            'message' => 'Produk berhasil ditambahkan.'
        ));
    }

    /**
     * Update Product
     */
    public function update($id)
    {
        $product = $this->product->getById($id);

        if (! $product) {
            return $this->jsonResponse(array(
                'status' => false,
                'message' => 'Produk tidak ditemukan.'
            ), 404);
        }

        $this->form_validation->set_rules(
            'nama_product',
            'Nama Produk',
            'required|trim|max_length[150]'
        );

        $this->form_validation->set_rules(
            'category_id',
            'Kategori',
            'required|integer'
        );

        if (! $this->form_validation->run()) {
            return $this->jsonResponse(array(
                'status' => false,
                'message' => validation_errors()
            ), 422);
        }

        $categoryId = (int) $this->input->post('category_id');

        if (! $this->product->categoryExists($categoryId)) {
            return $this->jsonResponse(array(
                'status' => false,
                'message' => 'Kategori tidak ditemukan.'
            ), 422);
        }

        $data = array(
            'nama_product' => $this->input->post('nama_product', TRUE),
            'category_id' => $categoryId,
        );

        $this->product->update($id, $data);

        return $this->jsonResponse(array(
            'status' => true,
            'message' => 'Produk berhasil diperbarui.'
        ));
    }

    /**
     * Delete Product
     */
    public function delete($id)
    {
        $product = $this->product->getById($id);

        if (! $product) {
            return $this->jsonResponse(array(
                'status' => false,
                'message' => 'Produk tidak ditemukan.'
            ), 404);
        }

        $this->product->delete($id);

        return $this->jsonResponse(array(
            'status' => true,
            'message' => 'Produk berhasil dihapus.'
        ));
    }

    public function search_categories()
    {
        $search = trim(
            (string) $this->input->get('q', TRUE)
        );

        $page = max(
            1,
            (int) $this->input->get('page')
        );

        $limit = 10;
        $offset = ($page - 1) * $limit;

        $categories = $this->product->searchCategories(
            $search,
            $limit,
            $offset
        );

        // Cek apakah masih ada data berikutnya.
        $hasMore = count($categories) > $limit;

        // Hapus data tambahan.
        $categories = array_slice($categories, 0, $limit);

        $results = array_map(function ($category) {
            return array(
                'id' => $category['id'],
                'text' => $category['nama_category']
            );
        }, $categories);

        return $this->jsonResponse(array(
            'results' => $results,
            'pagination' => array(
                'more' => $hasMore
            )
        ));
    }
}
