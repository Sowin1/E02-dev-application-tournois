/*
 ----------------------------------------------------------------------------
             Génération d'une base de données pour
                        SQL Server 2005
                       (5/1/2026 16:42:55)
 ----------------------------------------------------------------------------
     Nom de la base : BaseRobotFoot
     Projet : Espace de travail
     Auteur : DAVY
     Date de dernière modification : 5/1/2026 16:40:14
 ----------------------------------------------------------------------------
*/

drop database BaseRobotFoot
go

/* -----------------------------------------------------------------------------
      OUVERTURE DE LA BASE BaseRobotFoot
----------------------------------------------------------------------------- */

create database BaseRobotFoot
go

use BaseRobotFoot
go



/* -----------------------------------------------------------------------------
      TABLE : T_ROLE_ROL
----------------------------------------------------------------------------- */

create table T_ROLE_ROL
  (
     ROL_Id char(32)  not null  ,
     ROL_Nom char(32)  not null  
     ,
     constraint PK_T_ROLE_ROL primary key (ROL_Id)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : T_UTILISATEUR_UTL
----------------------------------------------------------------------------- */

create table T_UTILISATEUR_UTL
  (
     UTL_Mail char(64)  not null  ,
     ROL_Id char(32)  not null  ,
     UTL_Nom char(32)  not null  ,
     UTL_Prenom char(32)  not null  ,
     UTL_MotDePasse char(32)  not null  
     ,
     constraint PK_T_UTILISATEUR_UTL primary key (UTL_Mail)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : T_STATUTEQUIPE_SEQ
----------------------------------------------------------------------------- */

create table T_STATUTEQUIPE_SEQ
  (
     SEQ_Id NS  not null  ,
     SEQ_Etat char(32)  not null  
     ,
     constraint PK_T_STATUTEQUIPE_SEQ primary key (SEQ_Id)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : T_EQUIPE_EQP
----------------------------------------------------------------------------- */

create table T_EQUIPE_EQP
  (
     EQP_Nom char(32)  not null  ,
     CPT_Nom char(32)  not null  ,
     UTL_Mail char(64)  not null  ,
     EQP_DateCreation datetime  not null  ,
     EQP_ListeMembres ALV  not null  ,
     EQP_Etablissement char(32)  not null  
     ,
     constraint PK_T_EQUIPE_EQP primary key (EQP_Nom)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : T_STATUTSMATCH_STM
----------------------------------------------------------------------------- */

create table T_STATUTSMATCH_STM
  (
     STM_Id char(32)  not null  ,
     STM_Nom char(32)  not null  
     ,
     constraint PK_T_STATUTSMATCH_STM primary key (STM_Id)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : T_COMPETITION_CPT
----------------------------------------------------------------------------- */

create table T_COMPETITION_CPT
  (
     CPT_Nom char(32)  not null  ,
     CPT_Lieu char(64)  null  ,
     CPT_DateDebut datetime  not null  ,
     CPT_DateFin datetime  not null  ,
     CPT_Description char(256)  null  
     ,
     constraint PK_T_COMPETITION_CPT primary key (CPT_Nom)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : T_MATCH_MTC
----------------------------------------------------------------------------- */

create table T_MATCH_MTC
  (
     MTC_Id char(32)  not null  ,
     STM_Id char(32)  not null  ,
     CPT_Nom char(32)  not null  ,
     MTC_Commentaire char(32)  null  
     ,
     constraint PK_T_MATCH_MTC primary key (MTC_Id)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : Organise
----------------------------------------------------------------------------- */

create table Organise
  (
     UTL_Mail char(64)  not null  ,
     CPT_Nom char(32)  not null  
     ,
     constraint PK_Organise primary key (UTL_Mail, CPT_Nom)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : Accepte
----------------------------------------------------------------------------- */

create table Accepte
  (
     SEQ_Id NS  not null  ,
     EQP_Nom char(32)  not null  
     ,
     constraint PK_Accepte primary key (SEQ_Id, EQP_Nom)
  ) 
go



/* -----------------------------------------------------------------------------
      TABLE : Dispute
----------------------------------------------------------------------------- */

create table Dispute
  (
     MTC_Id char(32)  not null  ,
     EQP_Nom char(32)  not null  ,
     Score smallint  null  
     ,
     constraint PK_Dispute primary key (MTC_Id, EQP_Nom)
  ) 
go



/* -----------------------------------------------------------------------------
      REFERENCES SUR LES TABLES
----------------------------------------------------------------------------- */



alter table T_UTILISATEUR_UTL 
     add constraint FK_T_UTILISATEUR_UTL_T_ROLE_ROL foreign key (ROL_Id) 
               references T_ROLE_ROL (ROL_Id)
go




alter table T_EQUIPE_EQP 
     add constraint FK_T_EQUIPE_EQP_T_COMPETITION_CPT foreign key (CPT_Nom) 
               references T_COMPETITION_CPT (CPT_Nom)
go




alter table T_EQUIPE_EQP 
     add constraint FK_T_EQUIPE_EQP_T_UTILISATEUR_UTL foreign key (UTL_Mail) 
               references T_UTILISATEUR_UTL (UTL_Mail)
go




alter table T_MATCH_MTC 
     add constraint FK_T_MATCH_MTC_T_STATUTSMATCH_STM foreign key (STM_Id) 
               references T_STATUTSMATCH_STM (STM_Id)
go




alter table T_MATCH_MTC 
     add constraint FK_T_MATCH_MTC_T_COMPETITION_CPT foreign key (CPT_Nom) 
               references T_COMPETITION_CPT (CPT_Nom)
go




alter table Organise 
     add constraint FK_Organise_T_UTILISATEUR_UTL foreign key (UTL_Mail) 
               references T_UTILISATEUR_UTL (UTL_Mail)
go




alter table Organise 
     add constraint FK_Organise_T_COMPETITION_CPT foreign key (CPT_Nom) 
               references T_COMPETITION_CPT (CPT_Nom)
go




alter table Accepte 
     add constraint FK_Accepte_T_STATUTEQUIPE_SEQ foreign key (SEQ_Id) 
               references T_STATUTEQUIPE_SEQ (SEQ_Id)
go




alter table Accepte 
     add constraint FK_Accepte_T_EQUIPE_EQP foreign key (EQP_Nom) 
               references T_EQUIPE_EQP (EQP_Nom)
go




alter table Dispute 
     add constraint FK_Dispute_T_MATCH_MTC foreign key (MTC_Id) 
               references T_MATCH_MTC (MTC_Id)
go




alter table Dispute 
     add constraint FK_Dispute_T_EQUIPE_EQP foreign key (EQP_Nom) 
               references T_EQUIPE_EQP (EQP_Nom)
go




/*
 -----------------------------------------------------------------------------
               FIN DE GENERATION
 -----------------------------------------------------------------------------
*/