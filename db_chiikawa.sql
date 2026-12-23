use chiikawa_land;

-- 1. TABEL SATUAN
CREATE TABLE satuan (
    idsatuan CHAR(6) PRIMARY KEY,
    nama_satuan VARCHAR(45) NOT NULL,
    status TINYINT NOT NULL DEFAULT 1
);


-- 2. TABEL ROLE
CREATE TABLE role (
    idrole CHAR(6) PRIMARY KEY,
    nama_role VARCHAR(100) NOT NULL
);


-- 3. TABEL VENDOR
CREATE TABLE vendor (
    idvendor CHAR(6) PRIMARY KEY,
    nama_vendor VARCHAR(100) NOT NULL,
    badan_hukum CHAR(1) NOT NULL,
    status tinyint not null default 1
);


-- 4. TABEL USER
CREATE TABLE user (
    iduser CHAR(6) PRIMARY KEY,
    username VARCHAR(45) NOT NULL,
    password VARCHAR(100) NOT NULL,
    idrole CHAR(6) NOT NULL,

    CONSTRAINT fk_user_role
    FOREIGN KEY (idrole)
    REFERENCES role(idrole)
    on delete cascade
    on update cascade
);


-- 5. TABEL BARANG
CREATE TABLE barang (
    idbarang CHAR(6) PRIMARY KEY,
    jenis CHAR(1) NOT NULL,
    nama_barang VARCHAR(45) NOT NULL,
    idsatuan CHAR(6) NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    harga INT NOT NULL,

    CONSTRAINT fk_barang_satuan
    FOREIGN KEY (idsatuan)
    REFERENCES satuan(idsatuan)
	on delete cascade
    on update cascade
);


-- 6. TABEL MARGIN PENJUALAN
CREATE TABLE margin_penjualan (
    idmargin_penjualan CHAR(6) PRIMARY KEY,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    persen DOUBLE NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    iduser CHAR(6) NOT NULL,
    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_margin_user
    FOREIGN KEY (iduser)
    REFERENCES user(iduser)
	on delete cascade
    on update cascade
);

-- 7. TABEL PENGADAAN
create table pengadaan (
	idpengadaan char(6) primary key,
    user_iduser char(6) not null,
    timestamp timestamp not null default current_timestamp,
    status tinyint not null default 1,
    vendor_idvendor char(6) not null,
    subtotal_nilai int not null default 0,
    ppn int not null default 0,
    total_nilai int not null default 0,
    
    constraint fk_pengadaan_user
    FOREIGN KEY (user_iduser)
    references user(iduser)
	on delete cascade
    on update cascade,
    
    constraint fk_pengadaan_vendor
    foreign key (vendor_idvendor)
    references vendor(idvendor)
    on delete cascade
    on update cascade
    );
    
-- 8. tabel detail_pengadaan 
create table detail_pengadaan (
	iddetail_pengadaan char(6) primary key,
    harga_satuan int not null,
    jumlah int not null,
    sub_total int not null,
    idbarang char(6) not null, 
    idpengadaan char(6) not null,
    
    constraint fk_detailpengadaan_barang
    foreign key (idbarang)
    references barang(idbarang)
    on delete cascade
    on update cascade,
    
    constraint fk_detailpengadaan_pengadaan
    foreign key(idpengadaan)
    references pengadaan(idpengadaan)
    on delete cascade
    on update cascade
);

-- 9. tabel penerimaan
create table penerimaan (
	idpenerimaan char(6) primary key,
    created_at timestamp not null default current_timestamp,
    status tinyint not null default 1,
    idpengadaan char(6) not null,
    iduser char(6) not null,
    
    constraint fk_penerimaan_pengadaan
    foreign key (idpengadaan)
    references pengadaan(idpengadaan)
    on delete cascade
    on update cascade,
    
    constraint fk_penerimaan_user
    foreign key (iduser)
    references user(iduser)
    on delete cascade
    on update cascade
);

-- 10. tabel penjualan
CREATE TABLE penjualan (
    idpenjualan CHAR(6) PRIMARY KEY,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal_nilai INT NOT NULL DEFAULT 0,
    ppn INT NOT NULL DEFAULT 0,
    total_nilai INT NOT NULL DEFAULT 0,
    iduser CHAR(6) NOT NULL,
    idmargin_penjualan CHAR(6) NOT NULL,

    CONSTRAINT fk_penjualan_user
    FOREIGN KEY (iduser)
    REFERENCES user(iduser)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_penjualan_margin
    FOREIGN KEY (idmargin_penjualan)
    REFERENCES margin_penjualan(idmargin_penjualan)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- 11. tabel retur
CREATE TABLE `retur` (
    idretur CHAR(6) PRIMARY KEY,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idpenerimaan CHAR(6) NOT NULL,
    iduser CHAR(6) NOT NULL,

    CONSTRAINT fk_retur_penerimaan
    FOREIGN KEY (idpenerimaan)
    REFERENCES penerimaan(idpenerimaan)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_retur_user
    FOREIGN KEY (iduser)
    REFERENCES user(iduser)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- 12. detail_penerimaan
CREATE TABLE detail_penerimaan (
    iddetail_penerimaan CHAR(6) PRIMARY KEY,
    idpenerimaan CHAR(6) NOT NULL,
    barang_idbarang CHAR(6) NOT NULL,
    jumlah_terima INT NOT NULL,
    harga_satuan_terima INT NOT NULL,
    sub_total_terima INT NOT NULL,

    CONSTRAINT fk_detailpenerimaan_penerimaan
    FOREIGN KEY (idpenerimaan)
    REFERENCES penerimaan(idpenerimaan)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_detailpenerimaan_barang
    FOREIGN KEY (barang_idbarang)
    REFERENCES barang(idbarang)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- 13. tabel detail_penjualan
CREATE TABLE detail_penjualan (
    iddetail_penjualan CHAR(6) PRIMARY KEY,
    harga_satuan INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal INT NOT NULL,
    penjualan_idpenjualan CHAR(6) NOT NULL,
    idbarang CHAR(6) NOT NULL,

    CONSTRAINT fk_detailpenjualan_penjualan
    FOREIGN KEY (penjualan_idpenjualan)
    REFERENCES penjualan(idpenjualan)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_detailpenjualan_barang
    FOREIGN KEY (idbarang)
    REFERENCES barang(idbarang)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- 14. detail_retur
CREATE TABLE detail_retur (
    iddetail_retur CHAR(6) PRIMARY KEY,
    jumlah INT NOT NULL,
    alasan VARCHAR(200) NOT NULL,
    idretur CHAR(6) NOT NULL,
    iddetail_penerimaan CHAR(6) NOT NULL,

    CONSTRAINT fk_detailretur_retur
    FOREIGN KEY (idretur)
    REFERENCES retur(idretur)
    ON DELETE CASCADE
    ON UPDATE CASCADE,

    CONSTRAINT fk_detailretur_detailpenerimaan
    FOREIGN KEY (iddetail_penerimaan)
    REFERENCES detail_penerimaan(iddetail_penerimaan)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- 15. tabel kartu_stok
CREATE TABLE kartu_stok (
    idkartu_stok CHAR(6) PRIMARY KEY,
    jenis_transaksi char(1) NOT NULL,
    masuk INT NOT NULL DEFAULT 0,
    keluar INT NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idtransaksi CHAR(6) NOT NULL,
    idbarang CHAR(6) NOT NULL,

    CONSTRAINT fk_kartustok_barang
    FOREIGN KEY (idbarang)
    REFERENCES barang(idbarang)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);




USE chiikawa_land;

-- =========================================
-- 1. HAPUS FOREIGN KEY LAMA
-- =========================================

ALTER TABLE barang
DROP FOREIGN KEY fk_barang_satuan;

ALTER TABLE user
DROP FOREIGN KEY fk_user_role;

ALTER TABLE margin_penjualan
DROP FOREIGN KEY fk_margin_user;

ALTER TABLE pengadaan
DROP FOREIGN KEY fk_pengadaan_user,
DROP FOREIGN KEY fk_pengadaan_vendor;

ALTER TABLE detail_pengadaan
DROP FOREIGN KEY fk_detailpengadaan_barang,
DROP FOREIGN KEY fk_detailpengadaan_pengadaan;

ALTER TABLE penerimaan
DROP FOREIGN KEY fk_penerimaan_pengadaan,
DROP FOREIGN KEY fk_penerimaan_user;

ALTER TABLE penjualan
DROP FOREIGN KEY fk_penjualan_user,
DROP FOREIGN KEY fk_penjualan_margin;

ALTER TABLE `retur`
DROP FOREIGN KEY fk_retur_penerimaan,
DROP FOREIGN KEY fk_retur_user;

ALTER TABLE detail_penerimaan
DROP FOREIGN KEY fk_detailpenerimaan_penerimaan,
DROP FOREIGN KEY fk_detailpenerimaan_barang;

ALTER TABLE detail_penjualan
DROP FOREIGN KEY fk_detailpenjualan_penjualan,
DROP FOREIGN KEY fk_detailpenjualan_barang;

ALTER TABLE detail_retur
DROP FOREIGN KEY fk_detailretur_retur,
DROP FOREIGN KEY fk_detailretur_detailpenerimaan;

ALTER TABLE kartu_stok
DROP FOREIGN KEY fk_kartustok_barang;


-- =========================================
-- 2. KOSONGKAN DATA LAMA
-- =========================================

TRUNCATE TABLE detail_retur;
TRUNCATE TABLE detail_penjualan;
TRUNCATE TABLE detail_penerimaan;
TRUNCATE TABLE detail_pengadaan;
TRUNCATE TABLE kartu_stok;

TRUNCATE TABLE `retur`;
TRUNCATE TABLE penjualan;
TRUNCATE TABLE penerimaan;
TRUNCATE TABLE pengadaan;
TRUNCATE TABLE margin_penjualan;

TRUNCATE TABLE barang;
TRUNCATE TABLE user;
TRUNCATE TABLE vendor;
TRUNCATE TABLE role;
TRUNCATE TABLE satuan;


-- =========================================
-- 3. ALTER PRIMARY KEY DAN FOREIGN KEY
-- =========================================

-- 1. SATUAN
ALTER TABLE satuan
MODIFY idsatuan INT NOT NULL AUTO_INCREMENT;

-- 2. ROLE
ALTER TABLE role
MODIFY idrole INT NOT NULL AUTO_INCREMENT;

-- 3. VENDOR
ALTER TABLE vendor
MODIFY idvendor INT NOT NULL AUTO_INCREMENT,
MODIFY status CHAR(1) NOT NULL DEFAULT '1';

-- 4. USER
ALTER TABLE user
MODIFY iduser INT NOT NULL AUTO_INCREMENT,
MODIFY idrole INT NOT NULL;

-- 5. BARANG
ALTER TABLE barang
MODIFY idbarang INT NOT NULL AUTO_INCREMENT,
MODIFY idsatuan INT NOT NULL,
CHANGE COLUMN nama_barang nama VARCHAR(45) NOT NULL;

-- 6. MARGIN PENJUALAN
ALTER TABLE margin_penjualan
MODIFY idmargin_penjualan INT NOT NULL AUTO_INCREMENT,
MODIFY iduser INT NOT NULL;

-- 7. PENGADAAN
ALTER TABLE pengadaan
MODIFY idpengadaan BIGINT NOT NULL AUTO_INCREMENT,
MODIFY user_iduser INT NOT NULL,
MODIFY vendor_idvendor INT NOT NULL,
MODIFY status CHAR(1) NOT NULL DEFAULT '1';

-- 8. DETAIL PENGADAAN
ALTER TABLE detail_pengadaan
MODIFY iddetail_pengadaan BIGINT NOT NULL AUTO_INCREMENT,
MODIFY idbarang INT NOT NULL,
MODIFY idpengadaan BIGINT NOT NULL;

-- 9. PENERIMAAN
ALTER TABLE penerimaan
MODIFY idpenerimaan BIGINT NOT NULL AUTO_INCREMENT,
MODIFY idpengadaan BIGINT NOT NULL,
MODIFY iduser INT NOT NULL,
MODIFY status CHAR(1) NOT NULL DEFAULT '1';

-- 10. PENJUALAN
ALTER TABLE penjualan
MODIFY idpenjualan INT NOT NULL AUTO_INCREMENT,
MODIFY iduser INT NOT NULL,
MODIFY idmargin_penjualan INT NOT NULL;

-- 11. RETUR
ALTER TABLE `retur`
MODIFY idretur BIGINT NOT NULL AUTO_INCREMENT,
MODIFY idpenerimaan BIGINT NOT NULL,
MODIFY iduser INT NOT NULL;

-- 12. DETAIL PENERIMAAN
ALTER TABLE detail_penerimaan
MODIFY iddetail_penerimaan BIGINT NOT NULL AUTO_INCREMENT,
MODIFY idpenerimaan BIGINT NOT NULL,
MODIFY barang_idbarang INT NOT NULL;

-- 13. DETAIL PENJUALAN
ALTER TABLE detail_penjualan
MODIFY iddetail_penjualan BIGINT NOT NULL AUTO_INCREMENT,
MODIFY penjualan_idpenjualan INT NOT NULL,
MODIFY idbarang INT NOT NULL;

-- 14. DETAIL RETUR
ALTER TABLE detail_retur
MODIFY iddetail_retur INT NOT NULL AUTO_INCREMENT,
MODIFY idretur BIGINT NOT NULL,
MODIFY iddetail_penerimaan BIGINT NOT NULL;

-- 15. KARTU STOK
ALTER TABLE kartu_stok
MODIFY idkartu_stok BIGINT NOT NULL AUTO_INCREMENT,
MODIFY idtransaksi INT NOT NULL,
MODIFY idbarang INT NOT NULL;


-- =========================================
-- 4. PASANG KEMBALI FOREIGN KEY
-- =========================================

ALTER TABLE user
ADD CONSTRAINT fk_user_role
FOREIGN KEY (idrole)
REFERENCES role(idrole)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE barang
ADD CONSTRAINT fk_barang_satuan
FOREIGN KEY (idsatuan)
REFERENCES satuan(idsatuan)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE margin_penjualan
ADD CONSTRAINT fk_margin_user
FOREIGN KEY (iduser)
REFERENCES user(iduser)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE pengadaan
ADD CONSTRAINT fk_pengadaan_user
FOREIGN KEY (user_iduser)
REFERENCES user(iduser)
ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT fk_pengadaan_vendor
FOREIGN KEY (vendor_idvendor)
REFERENCES vendor(idvendor)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE detail_pengadaan
ADD CONSTRAINT fk_detailpengadaan_barang
FOREIGN KEY (idbarang)
REFERENCES barang(idbarang)
ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT fk_detailpengadaan_pengadaan
FOREIGN KEY (idpengadaan)
REFERENCES pengadaan(idpengadaan)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE penerimaan
ADD CONSTRAINT fk_penerimaan_pengadaan
FOREIGN KEY (idpengadaan)
REFERENCES pengadaan(idpengadaan)
ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT fk_penerimaan_user
FOREIGN KEY (iduser)
REFERENCES user(iduser)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE penjualan
ADD CONSTRAINT fk_penjualan_user
FOREIGN KEY (iduser)
REFERENCES user(iduser)
ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT fk_penjualan_margin
FOREIGN KEY (idmargin_penjualan)
REFERENCES margin_penjualan(idmargin_penjualan)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `retur`
ADD CONSTRAINT fk_retur_penerimaan
FOREIGN KEY (idpenerimaan)
REFERENCES penerimaan(idpenerimaan)
ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT fk_retur_user
FOREIGN KEY (iduser)
REFERENCES user(iduser)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE detail_penerimaan
ADD CONSTRAINT fk_detailpenerimaan_penerimaan
FOREIGN KEY (idpenerimaan)
REFERENCES penerimaan(idpenerimaan)
ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT fk_detailpenerimaan_barang
FOREIGN KEY (barang_idbarang)
REFERENCES barang(idbarang)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE detail_penjualan
ADD CONSTRAINT fk_detailpenjualan_penjualan
FOREIGN KEY (penjualan_idpenjualan)
REFERENCES penjualan(idpenjualan)
ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT fk_detailpenjualan_barang
FOREIGN KEY (idbarang)
REFERENCES barang(idbarang)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE detail_retur
ADD CONSTRAINT fk_detailretur_retur
FOREIGN KEY (idretur)
REFERENCES `retur`(idretur)
ON DELETE CASCADE ON UPDATE CASCADE,
ADD CONSTRAINT fk_detailretur_detailpenerimaan
FOREIGN KEY (iddetail_penerimaan)
REFERENCES detail_penerimaan(iddetail_penerimaan)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE kartu_stok
ADD CONSTRAINT fk_kartustok_barang
FOREIGN KEY (idbarang)
REFERENCES barang(idbarang)
ON DELETE CASCADE ON UPDATE CASCADE;


USE chiikawa_land;

-- 1. TABEL ROLE
INSERT INTO role (nama_role) VALUES
('admin'),
('master admin'),
('manager'),
('kasir'),
('auditor'),
('staff gudang');


-- 2. TABEL VENDOR
INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES
('PT Miniso Lifestyle Trading Indonesia', 'Y', 1),
('NAGANO', 'Y', 1),
('Uniqlo Co., Ltd', 'Y', 1),
('CV hj.ware berkah', 'N', 0),
('CV Anokonglo raya', 'N', 0);


-- 3. TABEL SATUAN
INSERT INTO satuan (nama_satuan, status) VALUES
('pcs', 1),
('pack', 1),
('box', 1),
('ctn', 1),
('kg', 1),
('roll', 1);


-- 4. TABEL USER
INSERT INTO `user` (username, password, idrole) VALUES
('usagi', 'pass123', 1),
('hj.ware', 'pass456', 2),
('anoko', 'pass789', 3),
('sisha', 'pass321', 4),
('chiikawa', 'pass654', 5),
('kurimanju', 'pass987', 6);


-- 5. TABEL MARGIN_PENJUALAN
INSERT INTO margin_penjualan (persen, status, iduser) VALUES
(15.5, 0, 3),
(5.0, 0, 3),
(10.0, 1, 3),
(11.5, 0, 3),
(25.0, 0, 3);


-- 6. TABEL BARANG
INSERT INTO barang (jenis, nama, idsatuan, status, harga) VALUES
('B', 'Boneka Chiikawa', 1, 1, 100000),
('B', 'Boneka Hachiware', 1, 1, 110000),
('B', 'Boneka Usagi', 1, 1, 105000),
('T', 'Tas Chiikawa', 1, 0, 150000),
('D', 'Dompet Hachiware', 1, 1, 50000),
('M', 'Gantungan Kunci Usagi', 1, 1, 25000),
('M', 'Stiker Chiikawa', 2, 1, 10000),
('M', 'Notebook Hachiware', 1, 0, 30000),
('P', 'Mug Chiikawa', 1, 0, 45000),
('D', 'Pouch Usagi', 1, 0, 40000);


use chiikawa_land;

-- data master
-- 1. VIEW MASTER ROLE
CREATE or replace VIEW v_master_role AS
SELECT
    idrole,
    nama_role
FROM role;


-- 2. VIEW MASTER SATUAN
CREATE or replace VIEW v_master_satuan AS
SELECT
    idsatuan,
    nama_satuan,
    status
FROM satuan;

-- 3. VIEW MASTER VENDOR
CREATE or replace VIEW v_master_vendor AS
SELECT
    idvendor,
    nama_vendor,
    badan_hukum,
    status
FROM vendor;

-- 4. VIEW MASTER USER
CREATE or replace VIEW v_master_user AS
SELECT
    u.iduser,
    u.username,
    u.idrole,
    r.nama_role
FROM user u
JOIN role r ON u.idrole = r.idrole;


-- 5. VIEW MASTER MARGIN
CREATE or replace VIEW v_master_margin AS
SELECT
    m.idmargin_penjualan,
    m.created_at,
    m.persen,
    m.status,
    m.iduser,
    u.username,
    m.updated_at
FROM margin_penjualan m
JOIN user u ON m.iduser = u.iduser;

-- 6. VIEW MASTER BARANG
CREATE or replace VIEW v_master_barang AS
SELECT
    b.idbarang,
    b.jenis,
    b.nama,
    b.harga,
    b.status,
    b.idsatuan,
    s.nama_satuan
FROM barang b
JOIN satuan s ON b.idsatuan = s.idsatuan;

-- transaksi 
-- 1. VIEW PENJUALAN
CREATE or replace VIEW v_penjualan AS
SELECT
    p.idpenjualan,
    p.created_at,
    p.subtotal_nilai,
    p.ppn,
    p.total_nilai,
    p.iduser,
    u.username,
    p.idmargin_penjualan,
    m.persen AS persen_margin,
    dp.iddetail_penjualan,
    dp.idbarang,
    b.nama,
    s.nama_satuan,
    dp.harga_satuan,
    dp.jumlah,
    dp.subtotal
FROM penjualan p
JOIN user u ON p.iduser = u.iduser
JOIN margin_penjualan m ON p.idmargin_penjualan = m.idmargin_penjualan
JOIN detail_penjualan dp ON p.idpenjualan = dp.penjualan_idpenjualan
JOIN barang b ON dp.idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;


-- 2. VIEW PENGADAAN
CREATE or replace VIEW v_pengadaan AS
SELECT
    p.idpengadaan,
    p.timestamp,
    p.status,
    p.user_iduser,
    u.username,
    p.vendor_idvendor,
    v.nama_vendor,
    p.subtotal_nilai,
    p.ppn,
    p.total_nilai,
    dp.iddetail_pengadaan,
    dp.idbarang,
    b.nama,
    s.nama_satuan,
    dp.harga_satuan,
    dp.jumlah,
    dp.sub_total
FROM pengadaan p
JOIN user u ON p.user_iduser = u.iduser
JOIN vendor v ON p.vendor_idvendor = v.idvendor
JOIN detail_pengadaan dp ON p.idpengadaan = dp.idpengadaan
JOIN barang b ON dp.idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;


-- 3. VIEW PENERIMAAN
CREATE or replace VIEW v_penerimaan AS
SELECT
    p.idpenerimaan,
    p.created_at,
    p.status,
    p.idpengadaan,
    pg.vendor_idvendor,
    v.nama_vendor,
    p.iduser,
    u.username,
    dp.iddetail_penerimaan,
    dp.barang_idbarang,
    b.nama,
    s.nama_satuan,
    dp.jumlah_terima,
    dp.harga_satuan_terima,
    dp.sub_total_terima
FROM penerimaan p
JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
JOIN vendor v ON pg.vendor_idvendor = v.idvendor
JOIN user u ON p.iduser = u.iduser
JOIN detail_penerimaan dp ON p.idpenerimaan = dp.idpenerimaan
JOIN barang b ON dp.barang_idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;

-- 4. VIEW RETUR
CREATE or replace VIEW v_retur AS
SELECT
    r.idretur,
    r.created_at,
    r.idpenerimaan,
    r.iduser,
    u.username,
    dr.iddetail_retur,
    dr.iddetail_penerimaan,
    dp.barang_idbarang,
    b.nama,
    s.nama_satuan,
    dr.jumlah,
    dr.alasan
FROM `retur` r
JOIN user u ON r.iduser = u.iduser
JOIN detail_retur dr ON r.idretur = dr.idretur
JOIN detail_penerimaan dp ON dr.iddetail_penerimaan = dp.iddetail_penerimaan
JOIN barang b ON dp.barang_idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;

-- iventaris
-- 1. VIEW KARTU STOK
CREATE or replace VIEW v_kartu_stok AS
SELECT
    ks.idkartu_stok,
    ks.jenis_transaksi,
    ks.idtransaksi,
    ks.created_at,
    ks.masuk,
    ks.keluar,
    ks.stock,
    ks.idbarang,
    b.nama,
    s.nama_satuan
FROM kartu_stok ks
JOIN barang b ON ks.idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;


-- 2. VIEW RINGKASAN STOK
CREATE or replace VIEW v_ringkasan_stok AS
SELECT
    b.idbarang,
    b.nama,
    s.nama_satuan,
    b.harga,
    b.status,
    ks.stock AS stok_terakhir
FROM barang b
JOIN satuan s ON b.idsatuan = s.idsatuan
JOIN kartu_stok ks ON b.idbarang = ks.idbarang;

-- 5. detail tabel 

-- 1. VIEW DETAIL PENGADAAN
CREATE OR REPLACE VIEW v_detail_pengadaan AS
SELECT
    dp.iddetail_pengadaan,
    dp.idpengadaan,
    dp.idbarang,
    b.nama,
    s.nama_satuan,
    dp.harga_satuan,
    dp.jumlah,
    dp.sub_total
FROM detail_pengadaan dp
JOIN barang b ON dp.idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;


-- 2. VIEW DETAIL PENERIMAAN
CREATE OR REPLACE VIEW v_detail_penerimaan AS
SELECT
    dp.iddetail_penerimaan,
    dp.idpenerimaan,
    dp.barang_idbarang,
    b.nama,
    s.nama_satuan,
    dp.jumlah_terima,
    dp.harga_satuan_terima,
    dp.sub_total_terima
FROM detail_penerimaan dp
JOIN barang b ON dp.barang_idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;


-- 3. VIEW DETAIL PENJUALAN
CREATE OR REPLACE VIEW v_detail_penjualan AS
SELECT
    dp.iddetail_penjualan,
    dp.penjualan_idpenjualan,
    dp.idbarang,
    b.nama,
    s.nama_satuan,
    dp.harga_satuan,
    dp.jumlah,
    dp.subtotal
FROM detail_penjualan dp
JOIN barang b ON dp.idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;


-- 4. VIEW DETAIL RETUR
CREATE OR REPLACE VIEW v_detail_retur AS
SELECT
    dr.iddetail_retur,
    dr.idretur,
    dr.iddetail_penerimaan,
    dp.barang_idbarang,
    b.nama,
    s.nama_satuan,
    dr.jumlah,
    dr.alasan
FROM detail_retur dr
JOIN detail_penerimaan dp ON dr.iddetail_penerimaan = dp.iddetail_penerimaan
JOIN barang b ON dp.barang_idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;


use chiikawa_land;

-- 1. function hitung ppn 
DROP FUNCTION IF EXISTS fn_hitung_ppn;

DELIMITER $$

CREATE FUNCTION fn_hitung_ppn(p_subtotal INT)
RETURNS int
DETERMINISTIC
BEGIN
    return round(p_subtotal * 0.11);
END$$

DELIMITER ;

-- 2. hitung harga jual
drop function if exists fn_harga_jual;

delimiter $$

create function fn_harga_jual(p_harga_beli int, p_margin double)
returns int
deterministic
begin
	 RETURN ROUND(p_harga_beli + (p_harga_beli * p_margin / 100));
END$$

DELIMITER ;



USE chiikawa_land;

-- 1. TRIGGER AFTER PENERIMAAN
DROP TRIGGER IF EXISTS tr_tambah_stok_penerimaan;

DELIMITER $$

CREATE TRIGGER tr_tambah_stok_penerimaan
AFTER INSERT ON detail_penerimaan
FOR EACH ROW
BEGIN
    INSERT INTO kartu_stok
    (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        idtransaksi,
        idbarang
    )
    VALUES
    (
        'M',
        NEW.jumlah_terima,
        0,
        COALESCE(
            (
                SELECT stock
                FROM kartu_stok
                WHERE idbarang = NEW.barang_idbarang
                ORDER BY idkartu_stok DESC
                LIMIT 1
            ), 0
        ) + NEW.jumlah_terima,
        NEW.idpenerimaan,
        NEW.barang_idbarang
    );
END$$

DELIMITER ;


-- 2. TRIGGER AFTER PENJUALAN
DROP TRIGGER IF EXISTS tr_potong_stok_penjualan;

DELIMITER $$

CREATE TRIGGER tr_potong_stok_penjualan
AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
    INSERT INTO kartu_stok
    (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        idtransaksi,
        idbarang
    )
    VALUES
    (
        'K',
        0,
        NEW.jumlah,
        COALESCE(
            (
                SELECT stock
                FROM kartu_stok
                WHERE idbarang = NEW.idbarang
                ORDER BY idkartu_stok DESC
                LIMIT 1
            ), 0
        ) - NEW.jumlah,
        NEW.penjualan_idpenjualan,
        NEW.idbarang
    );
END$$

DELIMITER ;


-- 3. TRIGGER AFTER RETUR
DROP TRIGGER IF EXISTS tr_potong_stok_retur;

DELIMITER $$

CREATE TRIGGER tr_potong_stok_retur
AFTER INSERT ON detail_retur
FOR EACH ROW
BEGIN
    INSERT INTO kartu_stok
    (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        idtransaksi,
        idbarang
    )
    VALUES
    (
        'K',
        0,
        NEW.jumlah,
        COALESCE(
            (
                SELECT ks.stock
                FROM kartu_stok ks
                WHERE ks.idbarang = (
                    SELECT dp.barang_idbarang
                    FROM detail_penerimaan dp
                    WHERE dp.iddetail_penerimaan = NEW.iddetail_penerimaan
                )
                ORDER BY ks.idkartu_stok DESC
                LIMIT 1
            ), 0
        ) - NEW.jumlah,
        NEW.idretur,
        (
            SELECT dp.barang_idbarang
            FROM detail_penerimaan dp
            WHERE dp.iddetail_penerimaan = NEW.iddetail_penerimaan
        )
    );
END$$

DELIMITER ;

show triggers;



USE chiikawa_land;

-- 1. SP TAMBAH HEADER PENGADAAN
DROP PROCEDURE IF EXISTS sp_tambah_pengadaan;

DELIMITER $$

CREATE PROCEDURE sp_tambah_pengadaan(
    IN p_user INT,
    IN p_vendor INT
)
BEGIN
    INSERT INTO pengadaan (
        user_iduser,
        vendor_idvendor,
        subtotal_nilai,
        ppn,
        total_nilai
    )
    VALUES (
        p_user,
        p_vendor,
        0,
        0,
        0
    );
END$$

DELIMITER ;


-- 2. SP TAMBAH DETAIL PENGADAAN
DROP PROCEDURE IF EXISTS sp_tambah_detail_pengadaan;

DELIMITER $$

CREATE PROCEDURE sp_tambah_detail_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_harga INT,
    IN p_jumlah INT
)
BEGIN
    INSERT INTO detail_pengadaan (
        harga_satuan,
        jumlah,
        sub_total,
        idbarang,
        idpengadaan
    )
    VALUES (
        p_harga,
        p_jumlah,
        p_harga * p_jumlah,
        p_idbarang,
        p_idpengadaan
    );

    UPDATE pengadaan
    SET subtotal_nilai = (
        SELECT SUM(sub_total)
        FROM detail_pengadaan
        WHERE idpengadaan = p_idpengadaan
    )
    WHERE idpengadaan = p_idpengadaan;

    UPDATE pengadaan
    SET ppn = fn_hitung_ppn(subtotal_nilai),
        total_nilai = subtotal_nilai + fn_hitung_ppn(subtotal_nilai)
    WHERE idpengadaan = p_idpengadaan;
END$$

DELIMITER ;


-- 3. SP TAMBAH HEADER PENERIMAAN
DROP PROCEDURE IF EXISTS sp_tambah_penerimaan;

DELIMITER $$

CREATE PROCEDURE sp_tambah_penerimaan(
    IN p_idpengadaan BIGINT,
    IN p_user INT
)
BEGIN
    INSERT INTO penerimaan (
        idpengadaan,
        iduser,
        status
    )
    VALUES (
        p_idpengadaan,
        p_user,
        'Y'
    );
END$$

DELIMITER ;


-- 4. SP TAMBAH DETAIL PENERIMAAN
DROP PROCEDURE IF EXISTS sp_tambah_detail_penerimaan;

DELIMITER $$

CREATE PROCEDURE sp_tambah_detail_penerimaan(
    IN p_idpenerimaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT,
    IN p_harga INT
)
BEGIN
    INSERT INTO detail_penerimaan (
        idpenerimaan,
        barang_idbarang,
        jumlah_terima,
        harga_satuan_terima,
        sub_total_terima
    )
    VALUES (
        p_idpenerimaan,
        p_idbarang,
        p_jumlah,
        p_harga,
        p_jumlah * p_harga
    );
END$$

DELIMITER ;


-- 5. SP TAMBAH HEADER PENJUALAN
DROP PROCEDURE IF EXISTS sp_tambah_penjualan;

DELIMITER $$

CREATE PROCEDURE sp_tambah_penjualan(
    IN p_user INT,
    IN p_margin INT
)
BEGIN
    INSERT INTO penjualan (
        iduser,
        idmargin_penjualan,
        subtotal_nilai,
        ppn,
        total_nilai
    )
    VALUES (
        p_user,
        p_margin,
        0,
        0,
        0
    );
END$$

DELIMITER ;


-- 6. SP TAMBAH DETAIL PENJUALAN
DROP PROCEDURE IF EXISTS sp_tambah_detail_penjualan;

DELIMITER $$

CREATE PROCEDURE sp_tambah_detail_penjualan(
    IN p_idpenjualan INT,
    IN p_idbarang INT,
    IN p_harga INT,
    IN p_jumlah INT
)
BEGIN
    INSERT INTO detail_penjualan (
        harga_satuan,
        jumlah,
        subtotal,
        penjualan_idpenjualan,
        idbarang
    )
    VALUES (
        p_harga,
        p_jumlah,
        p_harga * p_jumlah,
        p_idpenjualan,
        p_idbarang
    );

    UPDATE penjualan
    SET subtotal_nilai = (
        SELECT SUM(subtotal)
        FROM detail_penjualan
        WHERE penjualan_idpenjualan = p_idpenjualan
    )
    WHERE idpenjualan = p_idpenjualan;

    UPDATE penjualan
    SET ppn = fn_hitung_ppn(subtotal_nilai),
        total_nilai = subtotal_nilai + fn_hitung_ppn(subtotal_nilai)
    WHERE idpenjualan = p_idpenjualan;
END$$

DELIMITER ;


-- 7. SP TAMBAH RETUR
DROP PROCEDURE IF EXISTS sp_tambah_retur;

DELIMITER $$

CREATE PROCEDURE sp_tambah_retur(
    IN p_idpenerimaan BIGINT,
    IN p_user INT,
    IN p_iddetail_penerimaan BIGINT,
    IN p_jumlah INT,
    IN p_alasan VARCHAR(200)
)
BEGIN
    INSERT INTO `retur` (
        idpenerimaan,
        iduser
    )
    VALUES (
        p_idpenerimaan,
        p_user
    );

    INSERT INTO detail_retur (
        jumlah,
        alasan,
        idretur,
        iddetail_penerimaan
    )
    VALUES (
        p_jumlah,
        p_alasan,
        LAST_INSERT_ID(),
        p_iddetail_penerimaan
    );
END$$

DELIMITER ;
