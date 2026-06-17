<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Services\Upload;

class PropertyController extends Controller
{
    private const TYPES = ['Apartment', 'Villa', 'Plot', 'Commercial', 'Office', 'Building', 'Tower', 'Penthouse', 'Row House'];
    private const STATUSES = ['Available', 'Hold', 'Booked', 'Sold', 'Cancelled'];

    public function index(): void
    {
        $status = $this->request->input('status');
        $q = Property::query();
        if ($status) {
            $q->where('status', $status);
        }
        $properties = $q->orderBy('id', 'DESC')->get();
        foreach ($properties as &$p) {
            $p['primary_image'] = Property::primaryImage((int) $p['id']);
        }
        unset($p);

        $this->view('properties/index', [
            'pageTitle' => 'Properties',
            'active' => 'properties',
            'properties' => $properties,
            'statuses' => self::STATUSES,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        $this->view('properties/form', [
            'pageTitle' => 'New Property',
            'active' => 'properties',
            'property' => null,
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(): void
    {
        $this->validateCsrf();
        $id = Property::create($this->data());
        $this->handleImages((int) $id);
        $this->audit('create', 'Properties', 'Created property: ' . $this->request->input('project_name'), ['id' => $id]);
        $this->flashSuccess('Property created.');
        $this->redirect('/properties/' . $id);
    }

    public function show(string $id): void
    {
        $property = Property::find((int) $id);
        if (!$property) {
            Response::abort(404, 'Property not found.');
        }
        $this->view('properties/show', [
            'pageTitle' => $property['project_name'],
            'active' => 'properties',
            'property' => $property,
            'images' => PropertyImage::forProperty((int) $id),
        ]);
    }

    public function edit(string $id): void
    {
        $property = Property::find((int) $id);
        if (!$property) {
            Response::abort(404, 'Property not found.');
        }
        $this->view('properties/form', [
            'pageTitle' => 'Edit ' . $property['project_name'],
            'active' => 'properties',
            'property' => $property,
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'images' => PropertyImage::forProperty((int) $id),
        ]);
    }

    public function update(string $id): void
    {
        $this->validateCsrf();
        if (!Property::find((int) $id)) {
            Response::abort(404, 'Property not found.');
        }
        Property::update((int) $id, $this->data());
        $this->handleImages((int) $id);
        $this->audit('update', 'Properties', "Updated property #$id");
        $this->flashSuccess('Property updated.');
        $this->redirect('/properties/' . $id);
    }

    public function destroy(string $id): void
    {
        $this->validateCsrf();
        Property::delete((int) $id);
        $this->audit('delete', 'Properties', "Deleted property #$id");
        $this->flashSuccess('Property deleted.');
        $this->redirect('/properties');
    }

    private function data(): array
    {
        return [
            'project_name' => $this->request->input('project_name'),
            'property_type' => $this->request->input('property_type', 'Apartment'),
            'location' => $this->request->input('location'),
            'city' => $this->request->input('city'),
            'price' => $this->request->input('price') ?: null,
            'size' => $this->request->input('size'),
            'rera_number' => $this->request->input('rera_number'),
            'amenities' => $this->request->input('amenities'),
            'description' => $this->request->input('description'),
            'map_lat' => $this->request->input('map_lat') ?: null,
            'map_lng' => $this->request->input('map_lng') ?: null,
            'status' => $this->request->input('status', 'Available'),
        ];
    }

    private function handleImages(int $propertyId): void
    {
        $files = $_FILES['images'] ?? null;
        if (!$files || empty($files['name'][0])) {
            // brochure upload
            $brochure = $this->request->file('brochure');
            if ($brochure && !empty($brochure['name'])) {
                try {
                    $path = Upload::document($brochure, 'properties');
                    Property::update($propertyId, ['brochure' => $path]);
                } catch (\RuntimeException) {
                }
            }
            return;
        }
        $count = count($files['name']);
        $hasPrimary = PropertyImage::query()->where('property_id', $propertyId)->count() > 0;
        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            $single = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
            try {
                $path = Upload::image($single, 'properties');
                if ($path) {
                    PropertyImage::create(['property_id' => $propertyId, 'file_path' => $path, 'is_primary' => $hasPrimary ? 0 : 1]);
                    $hasPrimary = true;
                }
            } catch (\RuntimeException) {
            }
        }
        $brochure = $this->request->file('brochure');
        if ($brochure && !empty($brochure['name'])) {
            try {
                $path = Upload::document($brochure, 'properties');
                Property::update($propertyId, ['brochure' => $path]);
            } catch (\RuntimeException) {
            }
        }
    }
}
