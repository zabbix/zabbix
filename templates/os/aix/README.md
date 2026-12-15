
# AIX by Zabbix agent

## Overview

This is an official AIX template. It requires Zabbix agent 8.2 or newer.

#### Notes on filesystem (FS) discovery:
- The ext4/3/2 FS reserves space for privileged usage, typically set at 5% by default.
- BTRFS allocates a default of 10% of the volume for its own needs.
- To mitigate potential disasters, FS usage triggers are based on the maximum available space.
  - Utilization formula: `pused = 100 - 100 * (available / total - free + available)`
- The FS utilization chart, derived from graph prototypes, reflects FS reserved space as the difference between used and available space from the total volume.

#### Notes on LPAR and memory:
- Entitled capacity consumption can exceed 100% only on uncapped shared LPARs.
- Shared pool metrics require a shared LPAR with pool utilization authority enabled on the HMC.
- Computational memory utilization excludes file cache: `pused = 100 * avm * 4096 / total memory`.


## Requirements

Zabbix version: 8.2 and higher.

## Tested versions

This template has been tested on:
- AIX 6.1, 7.3

## Configuration

> Zabbix should be configured according to the instructions in the [Templates out of the box](https://www.zabbix.com/documentation/8.2/manual/config/templates_out_of_the_box) section.

## Setup

Install Zabbix agent on the AIX OS according to Zabbix documentation.

For shared pool metrics, enable "Allow performance information collection" for the LPAR on the HMC.


### Macros used

|Name|Description|Default|
|----|-----------|-------|
|{$AGENT.TIMEOUT}|<p>Timeout after which the agent is considered unavailable. Works only for agents reachable from Zabbix server/proxy (in passive mode).</p>|`3m`|
|{$AIX.CPU.EC.MAX.WARN}|<p>The warning threshold of entitled capacity consumption, in %.</p>|`100`|
|{$AIX.CPU.APP.MIN.WARN}|<p>The warning threshold of available physical processors in the shared pool.</p>|`0.1`|
|{$AIX.SWAP.PUSED.MAX.WARN}|<p>The warning threshold of paging space utilization, in %.</p>|`80`|
|{$AIX.MEMORY.COMP.MAX.WARN}|<p>The warning threshold of computational memory utilization, in %.</p>|`90`|
|{$VFS.FS.FSNAME.NOT_MATCHES}|<p>Used for filesystem discovery. Can be overridden on the host or linked template level.</p>|`^(/dev\|/sys\|/run\|/proc\|.+/shm$)`|
|{$VFS.FS.FSNAME.MATCHES}|<p>Used for filesystem discovery. Can be overridden on the host or linked template level.</p>|`.+`|
|{$VFS.FS.FSTYPE.MATCHES}|<p>Used for filesystem discovery. Can be overridden on the host or linked template level.</p>|`Macro too long. Please see the template.`|
|{$VFS.FS.FSTYPE.NOT_MATCHES}|<p>Used for filesystem discovery. Can be overridden on the host or linked template level.</p>|`^\s$`|
|{$VFS.FS.INODE.PFREE.MIN.CRIT}|<p>The critical threshold of the filesystem metadata utilization.</p>|`10`|
|{$VFS.FS.INODE.PFREE.MIN.WARN}|<p>The warning threshold of the filesystem metadata utilization.</p>|`20`|
|{$VFS.FS.PUSED.MAX.CRIT}|<p>The critical threshold of the filesystem utilization.</p>|`90`|
|{$VFS.FS.PUSED.MAX.WARN}|<p>The warning threshold of the filesystem utilization.</p>|`80`|
|{$AIX.VFS.DEV.NAME.MATCHES}|<p>Block devices to include in discovery.</p>|`^hdisk[0-9]+$`|
|{$AIX.VFS.DEV.NAME.NOT_MATCHES}|<p>Block devices to exclude from discovery.</p>|`CHANGE_IF_NEEDED`|
|{$AIX.VFS.DEV.IO.WARN}|<p>Warning threshold for disk I/O time in seconds.</p>|`0.9`|

### Items

|Name|Description|Type|Key and additional info|
|----|-----------|----|-----------------------|
|Number of running processes|<p>Number of processes in a running state.</p>|Zabbix agent|proc.num[,,run]|
|Number of processes|<p>Total number of processes in any state.</p>|Zabbix agent|proc.num[]|
|Interrupts per second|<p>Number of interrupts processed.</p>|Zabbix agent|system.cpu.intr<p>**Preprocessing**</p><ul><li>Change per second: </li></ul>|
|Total paging space|<p>The total size of the paging space, in bytes.</p>|Zabbix agent|system.swap.size[,total]|
|Free paging space|<p>The amount of free paging space, in bytes.</p>|Zabbix agent|system.swap.size[,free]|
|Paging space utilization|<p>The percentage of used paging space.</p>|Zabbix agent|system.swap.size[,pused]|
|Computational memory utilization|<p>Percentage of real memory used by computational pages (active virtual memory, avm): memory used by processes and the kernel, excluding file cache.</p>|Calculated|aix.memory.computational.pused|
|Processor load (1 min average per core)|<p>Calculated as the system CPU load divided by the number of CPU cores.</p>|Zabbix agent|system.cpu.load[percpu,avg1]|
|Processor load (5 min average per core)|<p>Calculated as the system CPU load divided by the number of CPU cores.</p>|Zabbix agent|system.cpu.load[percpu,avg5]|
|Processor load (15 min average per core)|<p>Calculated as the system CPU load divided by the number of CPU cores.</p>|Zabbix agent|system.cpu.load[percpu,avg15]|
|Context switches per second|<p>The combined rate at which all processors on the computer are switched from one thread to another.</p>|Zabbix agent|system.cpu.switches<p>**Preprocessing**</p><ul><li>Change per second: </li></ul>|
|Host name|<p>The host name of the system.</p>|Zabbix agent|system.hostname<p>**Preprocessing**</p><ul><li><p>Discard unchanged with heartbeat: `1d`</p></li></ul>|
|Host local time|<p>The local system time of the host.</p>|Zabbix agent|system.localtime|
|CPU available physical processors in the shared pool|<p>The number of available physical processors in the shared processor pool. Supported only on shared LPARs with shared processor pool utilization authority enabled.</p>|Zabbix agent|system.stat[cpu,app]|
|CPU entitled capacity consumed|<p>The percentage of entitled processing capacity consumed by the LPAR. Values above 100% are possible only for uncapped shared LPARs; dedicated LPARs always report 100%.</p>|Zabbix agent|system.stat[cpu,ec]|
|CPU idle time||Zabbix agent|system.stat[cpu,id]|
|CPU logical processor utilization||Zabbix agent|system.stat[cpu,lbusy]|
|CPU number of physical processors consumed||Zabbix agent|system.stat[cpu,pc]|
|CPU system time||Zabbix agent|system.stat[cpu,sy]|
|CPU user time||Zabbix agent|system.stat[cpu,us]|
|CPU iowait time||Zabbix agent|system.stat[cpu,wa]|
|Amount of data transferred||Zabbix agent|system.stat[disk,bps]|
|Number of transfers||Zabbix agent|system.stat[disk,tps]|
|Processor units is entitled to receive||Zabbix agent|system.stat[ent]|
|Kernel thread context switches||Zabbix agent|system.stat[faults,cs]|
|Device interrupts||Zabbix agent|system.stat[faults,in]|
|System calls||Zabbix agent|system.stat[faults,sy]|
|Block devices: Get data|<p>Retrieves block device configuration and I/O statistics for discovery and dependent items.</p>|Zabbix agent|vfs.dev.get[disk_stats,.*]|
|Length of the swap queue||Zabbix agent|system.stat[kthr,b]|
|Length of the run queue||Zabbix agent|system.stat[kthr,r]|
|Active virtual pages||Zabbix agent|system.stat[memory,avm]|
|Free real memory||Zabbix agent|system.stat[memory,fre]|
|File page-ins per second||Zabbix agent|system.stat[page,fi]|
|File page-outs per second||Zabbix agent|system.stat[page,fo]|
|Pages freed (page replacement)||Zabbix agent|system.stat[page,fr]|
|Pages paged in from paging space||Zabbix agent|system.stat[page,pi]|
|Pages paged out to paging space||Zabbix agent|system.stat[page,po]|
|Pages scanned by page-replacement algorithm||Zabbix agent|system.stat[page,sr]|
|System information|<p>Information as normally returned by `uname -a`.</p>|Zabbix agent|system.uname<p>**Preprocessing**</p><ul><li><p>Discard unchanged with heartbeat: `1d`</p></li></ul>|
|System uptime||Zabbix agent|system.uptime|
|Number of logged in users|<p>The number of users who are currently logged in.</p>|Zabbix agent|system.users.num|
|Checksum of /etc/passwd||Zabbix agent|vfs.file.cksum[/etc/passwd,sha256]<p>**Preprocessing**</p><ul><li><p>Discard unchanged with heartbeat: `1h`</p></li></ul>|
|Available memory|<p>Defined as free + cached + buffers.</p>|Zabbix agent|vm.memory.size[available]|
|Total memory|<p>Total memory expressed in bytes.</p>|Zabbix agent|vm.memory.size[total]|
|Version of Zabbix agent running||Zabbix agent|agent.version<p>**Preprocessing**</p><ul><li><p>Discard unchanged with heartbeat: `1d`</p></li></ul>|
|Host name of Zabbix agent running||Zabbix agent|agent.hostname<p>**Preprocessing**</p><ul><li><p>Discard unchanged with heartbeat: `1d`</p></li></ul>|
|Zabbix agent ping|<p>The agent always returns "1" for this item. May be used in combination with `nodata()` for the availability check.</p>|Zabbix agent|agent.ping|
|Zabbix agent availability|<p>Used for monitoring the availability status of the agent.</p>|Zabbix internal|zabbix[host,agent,available]|

### Triggers

|Name|Description|Expression|Severity|Dependencies and additional info|
|----|-----------|----------|--------|--------------------------------|
|AIX: Too many processes running||`avg(/AIX by Zabbix agent/proc.num[,,run],5m)>30`|Warning||
|AIX: Too many processes||`avg(/AIX by Zabbix agent/proc.num[],5m)>300`|Warning||
|AIX: High paging space utilization|<p>Paging space utilization has been above {$AIX.SWAP.PUSED.MAX.WARN}% for 5 minutes. When free paging space falls below the npswarn and npskill thresholds, AIX sends SIGDANGER and then SIGKILL to processes. Consider adding paging space or reducing memory usage.</p>|`min(/AIX by Zabbix agent/system.swap.size[,pused],5m)>{$AIX.SWAP.PUSED.MAX.WARN}`|Warning|**Depends on**:<br><ul><li>AIX: High computational memory utilization</li></ul>|
|AIX: High computational memory utilization|<p>Computational memory utilization has been above {$AIX.MEMORY.COMP.MAX.WARN}% for 5 minutes. AIX may start paging computational pages out to paging space, which degrades performance.</p>|`min(/AIX by Zabbix agent/aix.memory.computational.pused,5m)>{$AIX.MEMORY.COMP.MAX.WARN}`|Warning|**Depends on**:<br><ul><li>AIX: Lack of available memory on server</li></ul>|
|AIX: Processor load is too high||`avg(/AIX by Zabbix agent/system.cpu.load[percpu,avg1],5m)>5`|Warning||
|AIX: Hostname was changed||`last(/AIX by Zabbix agent/system.hostname,#1)<>last(/AIX by Zabbix agent/system.hostname,#2)`|Info||
|AIX: Shared processor pool is nearly exhausted|<p>Less than {$AIX.CPU.APP.MIN.WARN} physical processors have been available in the shared processor pool for 5 minutes. Uncapped LPARs in this pool may not be able to obtain CPU cycles beyond their entitled capacity.</p>|`max(/AIX by Zabbix agent/system.stat[cpu,app],5m)<{$AIX.CPU.APP.MIN.WARN}`|Warning||
|AIX: LPAR is consuming CPU above its entitlement|<p>Entitled capacity consumption has been above {$AIX.CPU.EC.MAX.WARN}% for 15 minutes. Values above 100% mean that an uncapped LPAR is borrowing CPU cycles from the shared processor pool. Consider reviewing the entitled capacity.</p>|`min(/AIX by Zabbix agent/system.stat[cpu,ec],15m)>{$AIX.CPU.EC.MAX.WARN}`|Warning||
|AIX: Disk I/O is overloaded|<p>Extended OS wait times for I/O operations may signal potential performance issues with the storage system.</p>|`avg(/AIX by Zabbix agent/system.stat[cpu,wa],5m)>20`|Warning||
|AIX: Host information was changed||`last(/AIX by Zabbix agent/system.uname,#1)<>last(/AIX by Zabbix agent/system.uname,#2)`|Info||
|AIX: Server has just been restarted||`change(/AIX by Zabbix agent/system.uptime)<0`|Info||
|AIX: /etc/passwd has been changed||`last(/AIX by Zabbix agent/vfs.file.cksum[/etc/passwd,sha256],#1)<>last(/AIX by Zabbix agent/vfs.file.cksum[/etc/passwd,sha256],#2)`|Warning||
|AIX: Lack of available memory on server||`last(/AIX by Zabbix agent/vm.memory.size[available])<20M`|Average||
|AIX: Zabbix agent is not available|<p>For passive checks only. The availability of the agent(s) and a host is used with `{$AGENT.TIMEOUT}` as the time threshold.</p>|`max(/AIX by Zabbix agent/zabbix[host,agent,available],{$AGENT.TIMEOUT})=0`|Average|**Manual close**: Yes|

### LLD rule Network interface discovery

|Name|Description|Type|Key and additional info|
|----|-----------|----|-----------------------|
|Network interface discovery|<p>Used for the discovery of network interfaces.</p>|Zabbix agent|net.if.discovery|

### Item prototypes for Network interface discovery

|Name|Description|Type|Key and additional info|
|----|-----------|----|-----------------------|
|Interface {#IFNAME}: Incoming network traffic||Zabbix agent|net.if.in[{#IFNAME}]<p>**Preprocessing**</p><ul><li>Change per second: </li><li><p>Custom multiplier: `8`</p></li></ul>|
|Interface {#IFNAME}: Outgoing network traffic||Zabbix agent|net.if.out[{#IFNAME}]<p>**Preprocessing**</p><ul><li>Change per second: </li><li><p>Custom multiplier: `8`</p></li></ul>|

### LLD rule Mounted filesystem discovery

|Name|Description|Type|Key and additional info|
|----|-----------|----|-----------------------|
|Mounted filesystem discovery|<p>The discovery of mounted filesystems with different types.</p>|Zabbix agent|vfs.fs.get[short]<p>**Preprocessing**</p><ul><li><p>Discard unchanged with heartbeat: `6h`</p></li></ul>|

### Item prototypes for Mounted filesystem discovery

|Name|Description|Type|Key and additional info|
|----|-----------|----|-----------------------|
|FS [{#FSNAME}]: Get data|<p>The `vfs.fs.get[full,{#FSNAME}]` key acquires disk space and inode statistics for the `{#FSNAME}` filesystem only. Later to be extracted by preprocessing in dependent items.</p>|Zabbix agent|vfs.fs.get[full,{#FSNAME}]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$[0]`</p></li></ul>|
|FS [{#FSNAME}]: Option: Read-only|<p>The filesystem is mounted as read-only. It is available only for Zabbix agents 6.4 and higher.</p>|Dependent item|vfs.fs.dependent[{#FSNAME},readonly]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.options`</p><p>⛔️Custom on fail: Discard value</p></li><li><p>Regular expression: `(?:^|,)ro\b 1`</p><p>⛔️Custom on fail: Set value to: `0`</p></li></ul>|
|FS [{#FSNAME}]: Inodes: Free, in %|<p>Free metadata space expressed in %.</p>|Dependent item|vfs.fs.dependent.inode[{#FSNAME},pfree]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.inodes.pfree`</p></li></ul>|
|FS [{#FSNAME}]: Space: Available|<p>Available storage space expressed in bytes.</p>|Dependent item|vfs.fs.dependent.size[{#FSNAME},free]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.bytes.free`</p></li></ul>|
|FS [{#FSNAME}]: Space: Available, in %|<p>Deprecated metric.</p><p>Space availability expressed as a percentage, calculated using the current and maximum available spaces.</p>|Dependent item|vfs.fs.dependent.size[{#FSNAME},pfree]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.bytes.pfree`</p></li></ul>|
|FS [{#FSNAME}]: Space: Used, in %|<p>Calculated as the percentage of currently used space compared to the maximum available space.</p>|Dependent item|vfs.fs.dependent.size[{#FSNAME},pused]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.bytes.pused`</p></li></ul>|
|FS [{#FSNAME}]: Space: Total|<p>Total space expressed in bytes.</p>|Dependent item|vfs.fs.dependent.size[{#FSNAME},total]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.bytes.total`</p></li></ul>|
|FS [{#FSNAME}]: Space: Used|<p>Used storage expressed in bytes.</p>|Dependent item|vfs.fs.dependent.size[{#FSNAME},used]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.bytes.used`</p></li></ul>|

### Trigger prototypes for Mounted filesystem discovery

|Name|Description|Expression|Severity|Dependencies and additional info|
|----|-----------|----------|--------|--------------------------------|
|AIX: FS [{#FSNAME}]: Filesystem has become read-only|<p>The filesystem has become read-only, possibly due to an I/O error. Available only for Zabbix agents 6.4 and higher.</p>|`last(/AIX by Zabbix agent/vfs.fs.dependent[{#FSNAME},readonly],#2)=0 and last(/AIX by Zabbix agent/vfs.fs.dependent[{#FSNAME},readonly])=1`|Average|**Manual close**: Yes|
|AIX: FS [{#FSNAME}]: Running out of free inodes|<p>Disk writing may fail if index nodes are exhausted, leading to error messages like "No space left on device" or "Disk is full", despite available free space.</p>|`min(/AIX by Zabbix agent/vfs.fs.dependent.inode[{#FSNAME},pfree],5m)<{$VFS.FS.INODE.PFREE.MIN.CRIT:"{#FSNAME}"}`|Average||
|AIX: FS [{#FSNAME}]: Running out of free inodes|<p>Disk writing may fail if index nodes are exhausted, leading to error messages like "No space left on device" or "Disk is full", despite available free space.</p>|`min(/AIX by Zabbix agent/vfs.fs.dependent.inode[{#FSNAME},pfree],5m)<{$VFS.FS.INODE.PFREE.MIN.WARN:"{#FSNAME}"}`|Warning|**Depends on**:<br><ul><li>AIX: FS [{#FSNAME}]: Running out of free inodes</li></ul>|
|AIX: FS [{#FSNAME}]: Space is critically low|<p>The volume's space usage exceeds the `{$VFS.FS.PUSED.MAX.CRIT:"{#FSNAME}"}%` limit.<br>The trigger expression is based on the current used and maximum available spaces.<br>Event name represents the total volume space, which can differ from the maximum available space, depending on the filesystem type.</p>|`min(/AIX by Zabbix agent/vfs.fs.dependent.size[{#FSNAME},pused],5m)>{$VFS.FS.PUSED.MAX.CRIT:"{#FSNAME}"}`|Average|**Manual close**: Yes|
|AIX: FS [{#FSNAME}]: Space is low|<p>The volume's space usage exceeds the `{$VFS.FS.PUSED.MAX.WARN:"{#FSNAME}"}%` limit.<br>The trigger expression is based on the current used and maximum available spaces.<br>Event name represents the total volume space, which can differ from the maximum available space, depending on the filesystem type.</p>|`min(/AIX by Zabbix agent/vfs.fs.dependent.size[{#FSNAME},pused],5m)>{$VFS.FS.PUSED.MAX.WARN:"{#FSNAME}"}`|Warning|**Manual close**: Yes<br>**Depends on**:<br><ul><li>AIX: FS [{#FSNAME}]: Space is critically low</li></ul>|

### LLD rule Block devices discovery

|Name|Description|Type|Key and additional info|
|----|-----------|----|-----------------------|
|Block devices discovery|<p>Discovers AIX block devices from vfs.dev.get.</p>|Dependent item|vfs.dev.dependent.discovery<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.config`</p></li><li><p>Discard unchanged with heartbeat: `1h`</p></li></ul>|

### Item prototypes for Block devices discovery

|Name|Description|Type|Key and additional info|
|----|-----------|----|-----------------------|
|Disk [{#DEVNAME}]: Block device size|<p>Total size of the block device.</p>|Dependent item|vfs.dev.disk.size[{#DEVNAME}]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.config[?(@.name == '{#DEVNAME}')].size_bytes.first()`</p></li></ul>|
|Disk [{#DEVNAME}]: Read rate|<p>Read operations completed per second.</p>|Dependent item|vfs.dev.disk.read[{#DEVNAME}]<p>**Preprocessing**</p><ul><li><p>JSON Path: `The text is too long. Please see the template.`</p></li><li>Change per second</li></ul>|
|Disk [{#DEVNAME}]: Write rate|<p>Write operations completed per second.</p>|Dependent item|vfs.dev.disk.write[{#DEVNAME}]<p>**Preprocessing**</p><ul><li><p>JSON Path: `The text is too long. Please see the template.`</p></li><li>Change per second</li></ul>|
|Disk [{#DEVNAME}]: Read bytes rate|<p>Number of bytes read per second.</p>|Dependent item|vfs.dev.disk.read.rate[{#DEVNAME}]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.values[?(@.name == '{#DEVNAME}')].stats.bytes_read.first()`</p></li><li>Change per second</li></ul>|
|Disk [{#DEVNAME}]: Write bytes rate|<p>Number of bytes written per second.</p>|Dependent item|vfs.dev.disk.write.rate[{#DEVNAME}]<p>**Preprocessing**</p><ul><li><p>JSON Path: `The text is too long. Please see the template.`</p></li><li>Change per second</li></ul>|
|Disk [{#DEVNAME}]: I/O time|<p>Time spent doing I/O.</p>|Dependent item|vfs.dev.disk.io.time[{#DEVNAME}]<p>**Preprocessing**</p><ul><li><p>JSON Path: `$.values[?(@.name == '{#DEVNAME}')].stats.io_time_ms.first()`</p></li><li><p>Custom multiplier: `0.001`</p></li><li>Change per second</li></ul>|

### Trigger prototypes for Block devices discovery

|Name|Description|Expression|Severity|Dependencies and additional info|
|----|-----------|----------|--------|--------------------------------|
|AIX: Disk [{#DEVNAME}]: High I/O time|<p>Disk I/O time has been above {$AIX.VFS.DEV.IO.WARN} for 5 minutes.</p>|`min(/AIX by Zabbix agent/vfs.dev.disk.io.time[{#DEVNAME}],5m)>{$AIX.VFS.DEV.IO.WARN}`|Warning||

## Feedback

Please report any issues with the template at [`https://support.zabbix.com`](https://support.zabbix.com)

You can also provide feedback, discuss the template, or ask for help at [`ZABBIX forums`](https://www.zabbix.com/forum/zabbix-suggestions-and-feedback)

