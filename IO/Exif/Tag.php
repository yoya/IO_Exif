<?php

/*
 * 2016/5/23- (c) yoya@awm.jp
 */

class IO_Exif_Tag {
    var $type, $count, $offset, $data;
    var $raw = null; // value field (4 bytes) of an unknown type, kept as is
    static function Factory($tagType, $tagCount, $tagOffset, $tagData, $byteOrder) {
        // echo "Factory: $tagType, $tagCount, $tagOffset, $tagData, $byteOrder\n";
        $tag = new IO_Exif_Tag();
        $tag->type = $tagType;
        $tag->count = $tagCount;
        $tag->offset = $tagOffset;
        if ($tagData === null) {
            $tag->data = null;
        } else {
            if (($tagType === 2 /*ASCII*/) ||
                ($tagType === 7 /*UNDEFINED*/) ||
                ($tagType === 129 /*UTF-8*/)) {
                $data = $tagData;
            } else {
                $bit = new IO_Exif_Bit();
                $bit->input($tagData);
                $bit->setByteOrder($byteOrder);
                $data = array();
                for ($i = 0 ; $i < $tagCount ; $i++) {
                    switch ($tagType) {
                    case 1: // "BYTE"
                        $d = $bit->getBYTE();
                        break;
                    case 3: // "SHORT"
                        $d = $bit->getSHORT();
                        break;
                    case 4: // "LONG"
                        $d = $bit->getLONG();
                        break;
                    case 5: // "RATIONAL"
                        $d = $bit->getRATIONAL();
                        break;
                    case 6: // "SBYTE"
                        $d = $bit->getSBYTE();
                        break;
                    case 8: // "SSHORT"
                        $d = $bit->getSSHORT();
                        break;
                    case 9: // "SLONG"
                        $d = $bit->getSLONG();
                        break;
                    case 10: // "SRATIONAL"
                        $d = $bit->getSRATIONAL();
                        break;
                    case 11: // "FLOAT"
                        $d = $bit->getFLOAT();
                        break;
                    case 12: // "DOUBLE"
                        $d = $bit->getDOUBLE();
                        break;
                    default:
                        throw new Exception("Unknown tag type:$tagType");
                    }
                    $data []= $d;
                }
            }
            $tag->data = $data;
        }
        return $tag;
    }
    // value bytes in the byte order (not padded)
    function buildData($byteOrder) {
        if (($this->type === 2 /*ASCII*/) ||
            ($this->type === 7 /*UNDEFINED*/) ||
            ($this->type === 129 /*UTF-8*/)) {
            return $this->data;
        }
        $bit = new IO_Exif_Bit();
        $bit->setByteOrder($byteOrder);
        foreach ($this->data as $d) {
            switch ($this->type) {
            case 1: // "BYTE"
                $bit->putBYTE($d);
                break;
            case 3: // "SHORT"
                $bit->putSHORT($d);
                break;
            case 4: // "LONG"
                $bit->putLONG($d);
                break;
            case 5: // "RATIONAL"
                $bit->putRATIONAL($d);
                break;
            case 6: // "SBYTE"
                $bit->putSBYTE($d);
                break;
            case 8: // "SSHORT"
                $bit->putSSHORT($d);
                break;
            case 9: // "SLONG"
                $bit->putSLONG($d);
                break;
            case 10: // "SRATIONAL"
                $bit->putSRATIONAL($d);
                break;
            case 11: // "FLOAT"
                $bit->putFLOAT($d);
                break;
            case 12: // "DOUBLE"
                $bit->putDOUBLE($d);
                break;
            default:
                throw new Exception("Unknown tag type:{$this->type}");
            }
        }
        return $bit->output();
    }
    function dump($opts) {
        $type = $this->type;
        $offset = $this->offset;
        $data = $this->data;
        //
        $tagTypeNameTable = self::getTypeNameTable();
        $typeStr = isset($tagTypeNameTable[$type]) ? $tagTypeNameTable[$type] : "(Unknown:$type)";
        echo " Type:$typeStr Count:".$this->count;
        if ($this->raw !== null) {
            echo " Raw:".bin2hex($this->raw);
        }
        if ($offset !== null) {
            echo " Offset:".$offset;
        }
        if ($data !== null) {
            echo " Data:";
            if (is_array($data)) {
                foreach ($data as $i => $d) {
                    echo " [$i]";
                    if (is_array($d)) {
                        echo $d[0]."/".$d[1];
                        if ($d[1] != 0) {
                            echo "=".($d[0]/$d[1]);
                        }
                    } else {
                        echo $d;
                    }
                }
            } else {
                echo $data;
            }
        }
        echo PHP_EOL;
    }
    static function getDataSize($type, $count) {
        $elementSizeTable = self::getElementSizeTable();
        if (isset($elementSizeTable[$type]) === false) {
            throw new Exception("unknown type $type");
        }
        return $elementSizeTable[$type] * $count;
    }
    static function getTagNameTable() {
        // ref) http://www.vieas.com/exif23.html
        static $tagNameTable =
            [
             /*
              * TIFF
              */
             0x0100 => 'ImageWidth',
             0x0101 => 'ImageLength',
             0x0102 => 'BitsPerSample',
             0x0103 => 'Compression',
             0x0106 => 'PhotometricInterpretation',
             0x010E => 'ImageDescription',
             0x010F => 'Make',
             0x0110 => 'Model',
             0x0111 => 'StripOffsets',
             0x0112 => 'Orientation',
             0x0115 => 'SamplesPerPixel',
             0x0116 => 'RowsPerStrip',
             0x0117 => 'StripByteCounts',
             0x011A => 'XResolution',
             0x011B => 'YResolution',
             0x011C => 'PlanarConfiguration',
             0x0128 => 'ResolutionUnit',
             0x012D => 'TransferFunction',
             0x0131 => 'Software',
             0x0132 => 'DateTime',
             0x013B => 'Artist',
             0x013E => 'WhitePoint',
             0x013F => 'PrimaryChromaticities',
             0x0201 => 'JPEGInterchangeFormat',
             0x0202 => 'JPEGInterchangeFormatLength',
             0x0211 => 'YCbCrCoefficients',
             0x0212 => 'YCbCrSubSampling',
             0x0213 => 'YCbCrPositioning',
             0x0214 => 'ReferenceBlackWhite',
             0x8298 => 'Copyright',
             0x8769 => 'Exif IFD Pointer',
             0x8825 => 'GPSInfo IFD Pointer',
             /*
              * Exif
              */
             0x829A => 'ExposureTime',
             0x829D => 'FNumber',
             0x8822 => 'ExposureProgram',
             0x8824 => 'SpectralSensitivity',
             0x8827 => 'PhotographicSensitivity',
             0x8828 => 'OECF',
             0x8830 => 'SensitivityType',
             0x8831 => 'StandardOutputSensitivity',
             0x8832 => 'RecommendedExposureIndex',
             0x8833 => 'ISOSpeed',
             0x8834 => 'ISOSpeedLatitudeyyy',
             0x8835 => 'ISOSpeedLatitudezzz',
             0x9000 => 'ExifVersion',
             0x9003 => 'DateTimeOriginal',
             0x9004 => 'DateTimeDigitized',
             0x9010 => 'OffsetTime',
             0x9011 => 'OffsetTimeOriginal',
             0x9012 => 'OffsetTimeDigitized',
             0x9101 => 'ComponentsConfiguration',
             0x9102 => 'CompressedBitsPerPixel',
             0x9201 => 'ShutterSpeedValue',
             0x9202 => 'ApertureValue',
             0x9203 => 'BrightnessValue',
             0x9204 => 'ExposureBiasValue',
             0x9205 => 'MaxApertureValue',
             0x9206 => 'SubjectDistance',
             0x9207 => 'MeteringMode',
             0x9208 => 'LightSource',
             0x9209 => 'Flash',
             0x920A => 'FocalLength',
             0x9214 => 'SubjectArea',
             0x927C => 'MakerNote',
             0x9286 => 'UserComment',
             0x9290 => 'SubSecTime',
             0x9291 => 'SubSecTimeOriginal',
             0x9292 => 'SubSecTimeDigitized',
             0x9400 => 'Temperature',
             0x9401 => 'Humidity',
             0x9402 => 'Pressure',
             0x9403 => 'WaterDepth',
             0x9404 => 'Acceleration',
             0x9405 => 'CameraElevationAngle',
             0xA000 => 'FlashpixVersion',
             0xA001 => 'ColorSpace',
             0xA002 => 'PixelXDimension',
             0xA003 => 'PixelYDimension',
             0xA004 => 'RelatedSoundFile',
             0xA005 => 'Interoperability IFD Pointer',
             0xA20B => 'FlashEnergy',
             0xA20C => 'SpatialFrequencyResponse',
             0xA20E => 'FocalPlaneXResolution',
             0xA20F => 'FocalPlaneYResolution',
             0xA210 => 'FocalPlaneResolutionUnit',
             0xA214 => 'SubjectLocation',
             0xA215 => 'ExposureIndex',
             0xA217 => 'SensingMethod',
             0xA300 => 'FileSource',
             0xA301 => 'SceneType',
             0xA302 => 'CFAPattern',
             0xA401 => 'CustomRendered',
             0xA402 => 'ExposureMode',
             0xA403 => 'WhiteBalance',
             0xA404 => 'DigitalZoomRatio',
             0xA405 => 'FocalLengthIn35mmFilm',
             0xA406 => 'SceneCaptureType',
             0xA407 => 'GainControl',
             0xA408 => 'Contrast',
             0xA409 => 'Saturation',
             0xA40A => 'Sharpness',
             0xA40B => 'DeviceSettingDescription',
             0xA40C => 'SubjectDistanceRange',
             0xA420 => 'ImageUniqueID',
             0xA430 => 'CameraOwnerName',
             0xA431 => 'BodySerialNumber',
             0xA432 => 'LensSpecification',
             0xA433 => 'LensMake',
             0xA434 => 'LensModel',
             0xA435 => 'LensSerialNumber',
             0xA436 => 'ImageTitle',
             0xA437 => 'Photographer',
             0xA438 => 'ImageEditor',
             0xA439 => 'CameraFirmware',
             0xA43A => 'RAWDevelopingSoftware',
             0xA43B => 'ImageEditingSoftware',
             0xA43C => 'MetadataEditingSoftware',
             0xA460 => 'CompositeImage',
             0xA461 => 'SourceImageNumberOfCompositeImage',
             0xA462 => 'SourceExposureTimesOfCompositeImage',
             0xA500 => 'Gamma',
             /*
              * GPS
              */
             0x0000 => 'GPSVersionID',
             0x0001 => 'GPSLatitudeRef',
             0x0002 => 'GPSLatitude',
             0x0003 => 'GPSLongitudeRef',
             0x0004 => 'GPSLongitude',
             0x0005 => 'GPSAltitudeRef',
             0x0006 => 'GPSAltitude',
             0x0007 => 'GPSTimeStamp',
             0x0008 => 'GPSSatellites',
             0x0009 => 'GPSStatus',
             0x000A => 'GPSMeasureMode',
             0x000B => 'GPSDOP',
             0x000C => 'GPSSpeedRef',
             0x000D => 'GPSSpeed',
             0x000E => 'GPSTrackRef',
             0x000F => 'GPSTrack',
             0x0010 => 'GPSImgDirectionRef',
             0x0011 => 'GPSImgDirection',
             0x0012 => 'GPSMapDatum',
             0x0013 => 'GPSDestLatitudeRef',
             0x0014 => 'GPSDestLatitude',
             0x0015 => 'GPSDestLongitudeRef',
             0x0016 => 'GPSDestLongitude',
             0x0017 => 'GPSDestBearingRef',
             0x0018 => 'GPSDestBearing',
             0x0019 => 'GPSDestDistanceRef',
             0x001A => 'GPSDestDistance',
             0x001B => 'GPSProcessingMethod',
             0x001C => 'GPSAreaInformation',
             0x001D => 'GPSDateStamp',
             0x001E => 'GPSDifferential',
             0x001F => 'GPSHPositioningError',
             ];
        return $tagNameTable;
    }
    static function getElementSizeTable() {
        static $elementSizeTable =
            [ /*BYTE*/     1 => 1, /*SBYTE*/      6 => 1,
              /*ASCII*/    2 => 1, /*UNDEFINED*/  7 => 1,
              /*UTF-8*/  129 => 1,
              /*SHORT*/    3 => 2, /*SSHORT*/     8 => 2,
              /*LONG*/     4 => 4, /*SLONG*/      9 => 4,
              /*RATIONAL*/ 5 => 8, /*SRATIONAL*/ 10 => 8,
              /*FLOAT*/   11 => 4, /*DOUBLE*/    12 => 8, ];
        return $elementSizeTable;
    }
    static function getTypeNameTable() {
        static $tagTypeNameTable =
            [ 1 => "BYTE"    ,  6 => "SBYTE"    ,
              2 => "ASCII"   ,  7 => "UNDEFINED",
              129 => "UTF-8",
              3 => "SHORT"   ,  8 => "SSHORT"   ,
              4 => "LONG"    ,  9 => "SLONG"    ,
              5 => "RATIONAL", 10 => "SRATIONAL",
              11 => "FLOAT"  , 12 => "DOUBLE"   , ];
        return $tagTypeNameTable;
    }
    static function getTagName($id) {
        $tagNameTable = self::getTagNameTable();
        if (isset($tagNameTable[$id])) {
            return $tagNameTable[$id];
        }
        return "(Unknown)";
    }
}
