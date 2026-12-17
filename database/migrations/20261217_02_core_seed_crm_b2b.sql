-- Migration 02 (Target: osave_core / webERP Core)
-- Seed referensi area, sales, pelanggan grosir B2B (debtorsmaster/custbranch) & CRM leads

INSERT IGNORE INTO `areas` (`areacode`, `areadescription`) VALUES
('BKS', 'Bekasi Raya');

INSERT IGNORE INTO `debtortype` (`typeid`, `typename`) VALUES
(1, 'Pelanggan Grosir B2B');

INSERT IGNORE INTO `holdreasons` (`reasoncode`, `reasondescription`, `dissallowinvoices`) VALUES
(1, 'Aktif / Normal', 0);

INSERT IGNORE INTO `salesman` (`salesmancode`, `salesmanname`, `smantel`, `smanfax`, `current`, `commissionperiod`, `commissiontypeid`, `glaccount`) VALUES
('OSV1', 'Tim Sales B2B O!Save', '021-8800100', '', 1, 0, 0, '4100');

INSERT IGNORE INTO `salestypes` (`typeabbrev`, `sales_type`) VALUES
('B2', 'Grosir B2B O!Save'),
('ED', 'Ritel EDLP');

INSERT IGNORE INTO `shippers` (`shipper_id`, `shippername`, `mincharge`) VALUES
(1, 'Armada DC O!Save', 0);

INSERT IGNORE INTO `debtorsmaster` (`debtorno`,`name`,`address1`,`address2`,`address3`,`address4`,`currcode`,`salestype`,`clientsince`,`holdreason`,`paymentterms`,`creditlimit`,`taxref`,`typeid`,`industry`,`leadsource`,`lifecycle`,`language_id`) VALUES
('CUSTB2B01','Toko Grosir Makmur Bekasi','Jl. Raya Narogong No. 88','Rawalumbu','Bekasi','Jawa Barat','IDR','B2','2026-12-14 00:00:00',1,'14',50000000,'01.234.567.8-407.000',1,'Retail','Direct','customer','id_ID.utf8'),
('CUSTB2B02','Koperasi Karyawan Cikarang','Kawasan Industri Jababeka','Cikarang','Bekasi','Jawa Barat','IDR','B2','2026-12-14 00:00:00',1,'30',75000000,'02.345.678.9-413.000',1,'Retail','Referral','customer','id_ID.utf8');

INSERT IGNORE INTO `custbranch` (`branchcode`,`debtorno`,`brname`,`braddress1`,`braddress2`,`braddress3`,`braddress4`,`area`,`salesman`,`phoneno`,`contactname`,`email`,`defaultlocation`,`taxgroupid`,`defaultshipvia`,`specialinstructions`) VALUES
('STR01','CUSTB2B01','Toko Grosir Makmur (Rawalumbu)','Jl. Raya Narogong No. 88','Rawalumbu','Bekasi','Jawa Barat','BKS','OSV1','0812-7700-8811','Budi Santoso','budi@grosirmakmur.id','STR01',1,1,'Pelanggan grosir B2B rutin cabang Rawalumbu'),
('DCBKS','CUSTB2B02','Koperasi Karyawan (DC Bekasi)','Kawasan Industri Jababeka','Cikarang','Bekasi','Jawa Barat','BKS','OSV1','0813-6600-9922','Rina Kartika','pengadaan@kopkar-ckr.id','DCBKS',1,1,'Pengambilan karton langsung dari DC Bekasi');

INSERT IGNORE INTO `crmleads` (`leadid`,`firstname`,`lastname`,`company`,`jobtitle`,`email`,`phone`,`address1`,`address2`,`address3`,`industry`,`sourceid`,`status`,`assignedto`,`estimatedvalue`,`currcode`,`notes`,`convertedto`,`convertedat`,`createdby`) VALUES
(1,'Budi','Santoso','Toko Grosir Makmur Bekasi','Pemilik','budi@grosirmakmur.id','0812-7700-8811','Jl. Raya Narogong No. 88','Rawalumbu','Bekasi','Retail',1,'converted','OSV1',25000000.00,'IDR','Terkonversi menjadi pelanggan B2B aktif CUSTB2B01','CUSTB2B01','2026-12-14 09:00:00','admin'),
(2,'Siti','Rahma','Warung Sembako Harapan Baru','Owner','siti@harapanbaru.id','0815-9900-4455','Jl. Perjuangan No. 12','Bekasi Utara','Bekasi','Retail',2,'qualified','OSV1',15000000.00,'IDR','Prospek grosir sembako bulanan untuk cabang STR01','',NULL,'admin');
