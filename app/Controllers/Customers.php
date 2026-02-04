<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Customers extends BaseController
{
    public function index()
    {

        echo bin2hex(random_bytes(32));
    }
    public function list()
    {
        $customers = [['id' => 1, 'name' => 'Alice'], ['id' => 2, 'name' => 'Bob']];
        return $this->response->setJSON($customers);
    }

    public function create()
    {
        $data = $this->request->getJSON();
        return $this->response->setJSON(['status' => 'success', 'message' => 'Customer created', 'data' => $data]);
    }
}
