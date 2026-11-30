<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Keranjang_controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('keranjang_model');
        $this->load->model('keranjang_produk_model');
        $this->load->model('produk_model');
        $this->load->model('produk_gambar_model');
        if (!$this->session->has_userdata('pelanggan_login')) {
            redirect('login');
            die;
        }
    }

    private function alert($tipe, $pesan)
    {
        $this->session->set_flashdata('message', '
            <div class="alert alert-' . $tipe . ' alert-dismissible fade show" role="alert">
                ' . $pesan . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        ');
    }

    private function hitung_total($keranjang_id)
    {
        $keranjang_produk = $this->keranjang_produk_model->get_by_keranjang($keranjang_id);
        $total = 0;
        foreach ($keranjang_produk as $item) {
            $produk_data = $this->produk_model->get_by_id($item['produk_id']);
            if ($produk_data) {
                $total += $produk_data['harga'] * $item['jumlah'];
            }
        }
        return $total;
    }

    public function index()
    {
        $pelanggan_id = $this->session->userdata('id');
        $keranjang = $this->keranjang_model->get_by_pelanggan($pelanggan_id);
        if ($keranjang) {
            $keranjang_id = $keranjang[0]['id_keranjang'];
            $keranjang_produk = $this->keranjang_produk_model->get_by_keranjang($keranjang_id);
            $produk = [];
            foreach ($keranjang_produk as $item) {
                $produk_data = $this->produk_model->get_by_id($item['produk_id']);
                if ($produk_data) {
                    $produk_data['id_keranjang_produk'] = $item['id_keranjang_produk'];
                    $produk_data['jumlah'] = $item['jumlah'];
                    $produk_data['gambar'] = $this->produk_gambar_model->get_by_produk_id($item['produk_id']);
                    $produk[] = $produk_data;
                }
            }
            $total = 0;
            foreach ($produk as $item) {
                $total += $item['harga'] * $item['jumlah'];
            }
            $data['total'] = $total;
            $data['keranjang_id'] = $keranjang[0]['id_keranjang'];
            $data['produk'] = $produk;
            $this->load->view('ecom/template/header');
            $this->load->view('ecom/keranjang', $data);
            $this->load->view('ecom/template/footer');
        } else {
            $this->alert('danger', 'Keranjang kosong!!');
            redirect(base_url());
        }
    }

    public function tambah()
    {
        $this->form_validation->set_rules('id_produk', 'ID produk', 'required');
        $this->form_validation->set_rules('jumlah', 'Jumlah', 'required');
        if ($this->form_validation->run() !== FALSE) {
            $this->__tambah_produk_keranjang();
        } else {
            redirect(base_url());
        }
    }

    private function __tambah_produk_keranjang()
    {
        $id_produk = $this->input->post('id_produk');
        $jumlah = $this->input->post('jumlah');
        $pelanggan_id = $this->session->userdata('id');

        $produk = $this->produk_model->get_by_id($id_produk);
        if (!$produk || $produk['stok'] < $jumlah) {
            $this->alert('danger', 'Stok produk tidak cukup!');
            redirect(base_url());
            return;
        }

        $keranjang = $this->keranjang_model->get_by_pelanggan($pelanggan_id);

        if (!$keranjang) {
            $this->db->insert('keranjang', [
                'pelanggan_id' => $pelanggan_id,
                'total' => 0
            ]);
            $keranjang_id = $this->db->insert_id();
        } else {
            $keranjang_id = $keranjang[0]['id_keranjang'];
        }

        $produk_di_keranjang = $this->keranjang_produk_model->get_by_produk_keranjang($keranjang_id, $id_produk);

        if ($produk_di_keranjang) {
            $jumlah_baru = $produk_di_keranjang['jumlah'] + $jumlah;
            $this->keranjang_produk_model->ubah(['jumlah' => $jumlah_baru], $produk_di_keranjang['id_keranjang_produk']);
        } else {
            $this->keranjang_produk_model->tambah([
                'keranjang_id' => $keranjang_id,
                'produk_id' => $id_produk,
                'jumlah' => $jumlah
            ]);
        }

        $this->keranjang_model->ubah(['total' => $this->hitung_total($keranjang_id)], $keranjang_id);

        $this->alert('success', 'Produk berhasil ditambahkan ke keranjang!');
        redirect(base_url('keranjang'));
    }

    public function ubah_keranjang()
    {
        $this->form_validation->set_rules('id_produk', 'ID produk', 'required');
        $this->form_validation->set_rules('jumlah', 'Jumlah', 'required');
        $this->form_validation->set_rules('id_keranjang_produk', 'ID keranjang', 'required');
        if ($this->form_validation->run() !== FALSE) {
            $this->__ubah_produk_keranjang();
        } else {
            redirect(base_url('keranjang'));
        }
    }

    private function __ubah_produk_keranjang()
    {
        $id_produk = $this->input->post('id_produk');
        $jumlah = $this->input->post('jumlah');
        $id_keranjang_produk = $this->input->post('id_keranjang_produk');

        $keranjang_produk = $this->keranjang_produk_model->get_by_id($id_keranjang_produk);
        if (!$keranjang_produk) {
            $this->alert('danger', 'Produk tidak ada di keranjang!');
            redirect(base_url('keranjang'));
            return;
        }

        $produk = $this->produk_model->get_by_id($id_produk);
        if (!$produk || $produk['stok'] < $jumlah) {
            $this->alert('danger', 'Stok produk tidak cukup!');
            redirect(base_url('keranjang'));
            return;
        }

        $this->keranjang_produk_model->ubah(['jumlah' => $jumlah], $id_keranjang_produk);
        $keranjang_id = $keranjang_produk['keranjang_id'];
        $this->keranjang_model->ubah(['total' => $this->hitung_total($keranjang_id)], $keranjang_id);

        $this->alert('success', 'Produk berhasil diubah di keranjang!');
        redirect(base_url('keranjang'));
    }

    public function hapus_produk_keranjang()
    {
        $this->form_validation->set_rules('id_keranjang_produk', 'ID keranjang produk', 'required');
        if ($this->form_validation->run() !== FALSE) {
            $this->__hapus_produk_keranjang();
        } else {
            redirect(base_url('keranjang'));
        }
    }

    private function __hapus_produk_keranjang()
    {
        $id_keranjang_produk = $this->input->post('id_keranjang_produk');
        $keranjang_produk = $this->keranjang_produk_model->get_by_id($id_keranjang_produk);
        if (!$keranjang_produk) {
            $this->alert('danger', 'Produk tidak ada di keranjang!');
            redirect(base_url('keranjang'));
            return;
        }

        $keranjang_id = $keranjang_produk['keranjang_id'];
        $this->keranjang_produk_model->hapus($id_keranjang_produk);

        $sisa = $this->keranjang_produk_model->get_by_keranjang($keranjang_id);
        if (empty($sisa)) {
            $this->keranjang_model->hapus($keranjang_id);
            $this->alert('success', 'Keranjang kosong!');
            redirect(base_url('keranjang'));
            return;
        }

        $this->keranjang_model->ubah(['total' => $this->hitung_total($keranjang_id)], $keranjang_id);
        $this->alert('success', 'Produk berhasil dihapus dari keranjang!');
        redirect(base_url('keranjang'));
    }
}