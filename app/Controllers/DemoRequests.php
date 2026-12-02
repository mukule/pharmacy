<?php

namespace App\Controllers;

use App\Libraries\DemoEmailService;
use App\Libraries\StaffService;
use App\Models\DemoRequestModel;

class DemoRequests extends BaseController
{
    public function index()
    {
        return view('demo/request', ['title' => 'Request a free demo']);
    }

    public function submit()
    {
        $post = $this->request->getPost([
            'pharmacy_name', 'contact_name', 'email', 'phone',
            'branch_name', 'location', 'message', 'website',
        ]);

        if (trim((string) ($post['website'] ?? '')) !== '') {
            return redirect()->back()->with('error', 'We could not submit your request. Please try again.');
        }

        $post['email'] = strtolower(trim((string) ($post['email'] ?? '')));
        $rules = [
            'pharmacy_name' => 'required|max_length[150]',
            'contact_name'  => 'required|max_length[120]',
            'email'         => 'required|valid_email|max_length[150]',
            'phone'         => 'permit_empty|max_length[30]',
            'branch_name'   => 'required|max_length[120]',
            'location'      => 'permit_empty|max_length[255]',
            'message'       => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (StaffService::emailTaken($post['email'])) {
            return redirect()->back()->withInput()->with('error', 'This email already has an account. Sign in or contact MyHesabu support.');
        }

        $requests = model(DemoRequestModel::class);
        $pending = $requests->where('email', $post['email'])->where('status', 'pending')->first();
        if ($pending !== null) {
            $notified = (new DemoEmailService())->notifyAdministrators($pending);
            if ($notified) {
                if (! $requests->update((int) $pending['id'], ['admin_notified_at' => date('Y-m-d H:i:s')])) {
                    log_message('error', 'Retried demo notification was sent, but its timestamp could not be saved.');
                }

                return redirect()->to('demo')->with('message', 'Your existing request is still awaiting review. The administrators have been notified again.');
            }

            return redirect()->to('demo')->with('warning', 'Your request is already awaiting review, but we could not email the administrators. The team can still review it in the admin dashboard.');
        }

        $id = $requests->insert([
            'pharmacy_name' => trim($post['pharmacy_name']),
            'contact_name'  => trim($post['contact_name']),
            'email'         => $post['email'],
            'phone'         => trim((string) ($post['phone'] ?? '')) ?: null,
            'branch_name'   => trim($post['branch_name']),
            'location'      => trim((string) ($post['location'] ?? '')) ?: null,
            'message'       => trim((string) ($post['message'] ?? '')) ?: null,
            'status'        => 'pending',
        ]);

        if (! $id) {
            log_message('error', 'Could not save a demo request: ' . json_encode($requests->errors()));

            return redirect()->back()->withInput()->with('error', 'We could not save your request. Please try again later.');
        }

        $request = $requests->find((int) $id);
        $notified = (new DemoEmailService())->notifyAdministrators($request);
        if ($notified) {
            if (! $requests->update((int) $id, ['admin_notified_at' => date('Y-m-d H:i:s')])) {
                log_message('error', 'Demo request administrator notification was sent, but its timestamp could not be saved.');
            }

            return redirect()->to('demo')->with('message', 'Your request has been received. Our team will review it and email you if it is approved.');
        }

        return redirect()->to('demo')->with('warning', 'Your request was saved, but we could not email the administrators. The team can still review it in the admin dashboard.');
    }
}
