-- Membuat / memperbarui SQL Server Agent Job: Weekly_Backup_JP_DOCUMENT_TRACKING
-- Jadwal: setiap Minggu pukul 03:30 (mengikuti pola Weekly_Backup_* di server)
-- Folder: E:\NEW BACKUP DB\JP_DOCUMENT_TRACKING_YYYYMMDD_HHMMSS.bak
-- Cleanup file > 1 bulan ditangani oleh job Weekly_Cleanup_Old_Backups_1Month.

USE msdb;
GO

SET NOCOUNT ON;

DECLARE @JobName      sysname = N'Weekly_Backup_JP_DOCUMENT_TRACKING';
DECLARE @ScheduleName sysname = N'Weekly_Sunday_03_30_JP_DOCUMENT_TRACKING';
DECLARE @JobId        uniqueidentifier;

SELECT @JobId = job_id FROM msdb.dbo.sysjobs WHERE name = @JobName;
IF @JobId IS NOT NULL
BEGIN
    EXEC msdb.dbo.sp_delete_job @job_id = @JobId, @delete_unused_schedule = 1;
    SET @JobId = NULL;
END

DECLARE @Command nvarchar(max) = N'
SET NOCOUNT ON;
SET XACT_ABORT ON;

DECLARE @DatabaseName sysname       = N''JP_DOCUMENT_TRACKING'';
DECLARE @BackupDir    nvarchar(260) = N''E:\NEW BACKUP DB'';
DECLARE @CopyOnly     bit           = 0;

DECLARE @Stamp        nvarchar(20)  = CONVERT(nvarchar(8), GETDATE(), 112) + N''_'' + REPLACE(CONVERT(nvarchar(8), GETDATE(), 108), N'':'', N'''');
DECLARE @BackupFile   nvarchar(400) = @BackupDir + N''\'' + @DatabaseName + N''_'' + @Stamp + N''.bak'';
DECLARE @BackupName   nvarchar(200) = @DatabaseName + N'' Full Backup '' + @Stamp;
DECLARE @EngineEd     int           = CAST(SERVERPROPERTY(''EngineEdition'') AS int);
DECLARE @Sql          nvarchar(max);

BEGIN TRY
    IF DB_ID(@DatabaseName) IS NULL
        THROW 50001, ''Database JP_DOCUMENT_TRACKING tidak ditemukan di server ini.'', 1;

    IF CAST(DATABASEPROPERTYEX(@DatabaseName, ''Status'') AS nvarchar(60)) <> N''ONLINE''
        THROW 50002, ''Database JP_DOCUMENT_TRACKING tidak dalam status ONLINE.'', 1;

    DECLARE @PathCheck TABLE (FileExists int, IsDir int, ParentExists int);
    INSERT INTO @PathCheck EXEC master.dbo.xp_fileexist @BackupDir;
    IF EXISTS (SELECT 1 FROM @PathCheck WHERE FileExists = 1 AND IsDir = 0)
        THROW 50003, ''Path backup bentrok dengan file yang sudah ada.'', 1;
    IF EXISTS (SELECT 1 FROM @PathCheck WHERE IsDir = 0)
        EXEC master.dbo.xp_create_subdir @BackupDir;

    SET @Sql = N''BACKUP DATABASE '' + QUOTENAME(@DatabaseName) + N'' TO DISK = @File WITH INIT, CHECKSUM, STATS = 10, NAME = @Name''
             + CASE WHEN @EngineEd <> 4 THEN N'', COMPRESSION'' ELSE N'''' END
             + CASE WHEN @CopyOnly = 1  THEN N'', COPY_ONLY''   ELSE N'''' END
             + N'';'';

    EXEC sys.sp_executesql
        @Sql,
        N''@File nvarchar(400), @Name nvarchar(200)'',
        @File = @BackupFile,
        @Name = @BackupName;

    RESTORE VERIFYONLY FROM DISK = @BackupFile WITH CHECKSUM;
END TRY
BEGIN CATCH
    THROW;
END CATCH;
';

EXEC msdb.dbo.sp_add_job
    @job_name              = @JobName,
    @enabled               = 1,
    @description           = N'Backup FULL mingguan database JP_DOCUMENT_TRACKING ke E:\NEW BACKUP DB dengan CHECKSUM dan VERIFYONLY (retensi 1 bulan oleh Weekly_Cleanup_Old_Backups_1Month).',
    @owner_login_name      = N'sa',
    @job_id                = @JobId OUTPUT;

EXEC msdb.dbo.sp_add_jobstep
    @job_id                = @JobId,
    @step_name             = N'Backup Full & Verify JP_DOCUMENT_TRACKING',
    @step_id               = 1,
    @subsystem             = N'TSQL',
    @database_name         = N'master',
    @command               = @Command,
    @retry_attempts        = 1,
    @retry_interval        = 5,
    @on_success_action     = 1,
    @on_fail_action        = 2;

EXEC msdb.dbo.sp_add_jobschedule
    @job_id                 = @JobId,
    @name                   = @ScheduleName,
    @enabled                = 1,
    @freq_type              = 8,      -- Weekly
    @freq_interval          = 1,      -- Sunday
    @freq_recurrence_factor = 1,      -- Every 1 week
    @active_start_time      = 033000; -- 03:30:00

EXEC msdb.dbo.sp_add_jobserver
    @job_id      = @JobId,
    @server_name = N'(local)';

SELECT j.name AS JobName, j.enabled, s.name AS ScheduleName, s.active_start_time
FROM msdb.dbo.sysjobs j
LEFT JOIN msdb.dbo.sysjobschedules js ON js.job_id = j.job_id
LEFT JOIN msdb.dbo.sysschedules s ON s.schedule_id = js.schedule_id
WHERE j.name = @JobName;
GO
