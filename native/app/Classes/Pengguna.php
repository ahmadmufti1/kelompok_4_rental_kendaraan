<?php
declare(strict_types=1);

abstract class Pengguna
{
    // Abstraksi akun umum; data sensitif privat dan diubah lewat validasi.
    private ?int $idPengguna;
    private string $nama;
    private string $password;

    public function __construct(?int $idPengguna, string $nama, string $password)
    {
        $this->idPengguna = $idPengguna;
        $this->setNama($nama);
        $this->setPassword($password);
    }

    public function getIdPengguna(): ?int
    {
        return $this->idPengguna;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function setNama(string $nama): void
    {
        $nama = trim($nama);
        if ($nama === '') {
            throw new InvalidArgumentException('Nama pengguna wajib diisi.');
        }
        $this->nama = $nama;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        if (strlen($password) < 6) {
            throw new InvalidArgumentException('Password minimal 6 karakter.');
        }
        $this->password = $password;
    }

    public function login(string $password): bool
    {
        return password_verify($password, $this->password);
    }

    /** @return array<string, string> */
    abstract public function tampilkanMenu(): array;
}
