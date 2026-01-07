<?php

namespace App\Entity;

use App\Repository\TCOMPETITIONCPTRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TCOMPETITIONCPTRepository::class)]
#[ORM\Table(name: 'T_COMPETITION_CPT')]
class TCOMPETITIONCPT
{
    #[ORM\Id]
    #[ORM\Column(name: 'CPT_Nom', length: 255)]
    private ?string $CPT_Nom = null;
    #[ORM\Column(name: 'UTL_Mail', length: 255, nullable: true)]
    private ?string $UTL_Mail = null;

    #[ORM\Column(name: 'CPT_Lieu', length: 255, nullable: true)]
    private ?string $CPT_Lieu = null;

    #[ORM\Column(name: 'CPT_DateDebut', type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $CPT_DateDebut = null;

    #[ORM\Column(name: 'CPT_DateFin', type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $CPT_dateFin = null;

    #[ORM\Column(name: 'CPT_Description', length: 255, nullable: true)]
    private ?string $CPT_Description = null;

    #[ORM\Column(name: 'CPT_Id')]
    private ?int $CPT_Id = null;



    public function getCPTNom(): ?string
    {
        return $this->CPT_Nom;
    }

    public function setCPTNom(string $CPT_Nom): static
    {
        $this->CPT_Nom = $CPT_Nom;

        return $this;
    }
    public function getUTLMail(): ?string
    {
        return $this->UTL_Mail;
    }

    public function setUTLMail(string $UTL_Mail): static
    {
        $this->UTL_Mail = $UTL_Mail;

        return $this;
    }

    public function getCPTLieu(): ?string
    {
        return $this->CPT_Lieu;
    }

    public function setCPTLieu(?string $CPT_Lieu): static
    {
        $this->CPT_Lieu = $CPT_Lieu;

        return $this;
    }

    public function getCPTDateDebut(): ?\DateTimeInterface
    {
        return $this->CPT_DateDebut;
    }

    public function setCPTDateDebut(?\DateTimeInterface $CPT_DateDebut): static
    {
        $this->CPT_DateDebut = $CPT_DateDebut;
        return $this;
    }

    public function getCPTDateFin(): ?\DateTimeInterface
    {
        return $this->CPT_dateFin;
    }

    public function setCPTDateFin(?\DateTimeInterface $CPT_dateFin): static
    {
        $this->CPT_dateFin = $CPT_dateFin;
        return $this;
    }

    public function getCPTDescription(): ?string
    {
        return $this->CPT_Description;
    }

    public function setCPTDescription(?string $CPT_Description): static
    {
        $this->CPT_Description = $CPT_Description;

        return $this;
    }
    public function __tostring()
    {
        // Format the dates safely, default to empty string if null
        $debut = $this->CPT_DateDebut?->format('Y-m-d') ?? '';
        $fin   = $this->CPT_dateFin?->format('Y-m-d') ?? '';

        // Build a string representation of your entity
        return sprintf(
            '%s (%s - %s) at %s',
            $this->CPT_Nom ?? '',
            $debut,
            $fin,
            $this->CPT_Lieu ?? ''
        );
    }
    public function getCPTDateDebutString(): string
    {
        return $this->CPT_DateDebut?->format('Y-m-d') ?? '';
    }
    public function getCPTDateFinString(): string
    {
        return $this->CPT_dateFin?->format('Y-m-d') ?? '';
    }

    public function getCPTId(): ?int
    {
        return $this->CPT_Id;
    }

    public function setCPTId(int $CPT_Id): static
    {
        $this->CPT_Id = $CPT_Id;

        return $this;
    }
}
