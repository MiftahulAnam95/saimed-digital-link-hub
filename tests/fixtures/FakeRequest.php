<?php
namespace Illuminate\Http;
class FakeSession { public function flash($key, $value): void { $_SESSION[$key] = $value; } }
class Request {
    private FakeSession $store;
    public function __construct(private array $data, private mixed $upload = null) { $this->store = new FakeSession(); }
    public function input($name, $default = null): mixed { return $this->data[$name] ?? $default; }
    public function has($name): bool { return array_key_exists($name, $this->data); }
    public function file($name): mixed { return $this->upload; }
    public function session(): FakeSession { return $this->store; }
}
