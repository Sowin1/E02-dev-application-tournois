<?php

namespace App\Entity;

use App\Repository\EquipeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EquipeRepository::class)]
#[ORM\Table(name: 'T_EQUIPE_EQP')]
class Equipe
{
    #[ORM\Id]
    #[ORM\Column(name: 'SEQ_Id', type: 'integer')]
    private int $id = 1;

    #[ORM\Column(name: 'EQP_Nom', length: 255)]
    private ?string $nom = null;

    #[ORM\Column(name: 'UTL_Mail', length: 255)]
    private ?string $mail = null;

    #[ORM\Column(name: 'EQP_Membres', length: 255)]
    private ?string $membres = null;

    #[ORM\Column(name: 'CPT_Nom', length: 255)]
    private ?string $competition = null;

    #[ORM\Column(name: 'EQP_Etablissement', length: 255)]
    private ?string $etablissement = null;

    #[ORM\Column(name: 'EQP_DateCreation', type: 'datetime_immutable')]
    private ?\DateTimeImmutable $date = null;

    // ---------- GETTERS / SETTERS ----------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;
        return $this;
    }

    public function getMail(): ?string
    {
        return $this->mail;
    }

    public function setMail(string $mail): self
    {
        $this->mail = $mail;
        return $this;
    }

    public function getMembres(): ?string
    {
        return $this->membres;
    }

    public function setMembres(string $membres): self
    {
        $this->membres = $membres;
        return $this;
    }

    public function getCompetition(): ?string
    {
        return $this->competition;
    }

    public function setCompetition(string $competition): self
    {
        $this->competition = $competition;
        return $this;
    }

    public function getEtablissement(): ?string
    {
        return $this->etablissement;
    }

    public function setEtablissement(string $etablissement): self
    {
        $this->etablissement = $etablissement;
        return $this;
    }

    public function getDate(): ?\DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(\DateTimeImmutable $date): self
    {
        $this->date = $date;
        return $this;
    }
}
